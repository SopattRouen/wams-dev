<?php

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Models\Customer\Connection;
use App\Models\Master\Lookup;
use App\Models\Service\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'request_type'      => ['nullable', Rule::in(Lookup::codes('request_type'))],
            'status'            => ['nullable', Rule::in(self::STATUSES)],
            'assigned_to'       => 'nullable|integer|exists:employees,id',
            'customer_id'       => 'nullable|integer|exists:customers,id',
        ] + \App\Support\ZoneFilter::rules());

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = ServiceRequest::query()->with([
            'customer:id,customer_code,full_name,phone',
            'connection:id,location_code',
            'assignee:id,full_name',
        ]);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('ticket_number', 'ilike', "%{$keyword}%")
                    ->orWhere('description', 'ilike', "%{$keyword}%")
                    ->orWhereHas('customer', fn ($q) => $q->where('full_name', 'ilike', "%{$keyword}%")
                        ->orWhere('customer_code', 'ilike', "%{$keyword}%"))
                    ->orWhereHas('connection', fn ($q) => $q->where('location_code', 'ilike', "%{$keyword}%"));
            });
        }

        foreach (['request_type', 'status', 'assigned_to', 'customer_id'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }

        // Zones picked: requests on a connection in them. Only a branch: the
        // request's own branch (also catches requests with no connection).
        if (!empty($validated['zone_ids']) || !empty($validated['zone_id'])) {
            $zoneIds = \App\Support\ZoneFilter::ids($validated);
            $query->whereHas('connection', fn ($q) => $q->whereIn('zone_id', $zoneIds));
        } elseif (!empty($validated['branch_id'])) {
            $query->where('service_requests.branch_id', $validated['branch_id']);
        }

        $query->orderBy('id', $validated['sort_direction'] ?? 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $serviceRequest->load([
            'customer:id,customer_code,full_name,phone',
            'connection:id,location_code,zone_id',
            // The connection's zone (the detail's Zone field).
            'connection.zone:id,code,name',
            'assignee:id,full_name',
            'branch:id,code,name_kh',
        ]);

        return response()->json(['data' => $serviceRequest], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $this->validated($request);

            DB::transaction(function () use ($validated) {
                ServiceRequest::create($validated + [
                    // The branch of the connection's zone (else the current branch).
                    'branch_id'     => !empty($validated['connection_id'])
                        ? \App\Models\Customer\Connection::with('zone:id,branch_id')->find($validated['connection_id'])?->zone?->branch_id
                        : null,
                    'ticket_number' => $this->nextTicketNumber(),
                    'status'        => 'open',
                ]);
            });

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
    {
        return $this->attempt(function () use ($request, $serviceRequest) {
            $serviceRequest->update($this->validated($request));

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    // Move along open → in_progress → resolved → closed (resolved_at is kept in step).
    public function updateStatus(Request $request, ServiceRequest $serviceRequest)
    {
        return $this->attempt(function () use ($request, $serviceRequest) {
            $validated = $request->validate([
                'status'        => ['required', Rule::in(self::STATUSES)],
                'assigned_to'   => 'nullable|integer|exists:employees,id',
            ]);

            $serviceRequest->status = $validated['status'];
            if (array_key_exists('assigned_to', $validated)) {
                $serviceRequest->assigned_to = $validated['assigned_to'];
            }

            if (in_array($validated['status'], ['resolved', 'closed'])) {
                $serviceRequest->resolved_at ??= now();
            } else {
                $serviceRequest->resolved_at = null;
            }

            $serviceRequest->save();

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(ServiceRequest $serviceRequest)
    {
        return $this->attempt(function () use ($serviceRequest) {
            $serviceRequest->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'customer_id'   => 'nullable|integer|exists:customers,id',
            'connection_id' => 'nullable|integer|exists:connections,id',
            'request_type'  => ['required', Rule::in(Lookup::codes('request_type'))],
            'description'   => 'nullable|string',
            'assigned_to'   => 'nullable|integer|exists:employees,id',
        ]);

        // The connection must be the customer's own.
        if (!empty($validated['connection_id'])) {
            $ownerId = Connection::whereKey($validated['connection_id'])->value('customer_id');
            if (!empty($validated['customer_id']) && $ownerId !== (int) $validated['customer_id']) {
                throw ValidationException::withMessages(['connection_id' => 'This connection belongs to another customer.']);
            }
            $validated['customer_id'] ??= $ownerId;
        }

        return $validated;
    }

    // SR2612-0001: year/month (YYMM) + running number for the month.
    private function nextTicketNumber(): string
    {
        $base = 'SR' . now()->format('ym') . '-';

        // Across all branches: the number must be unique everywhere.
        $last = ServiceRequest::withoutGlobalScope('branch')->where('ticket_number', 'like', $base . '%')
            ->orderByDesc('ticket_number')
            ->lockForUpdate()
            ->value('ticket_number');

        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
