<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer\Meter;
use App\Models\Master\Lookup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MeterController extends Controller
{
    public const STATUSES = ['active', 'faulty', 'replaced', 'removed'];

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'connection_id'     => 'nullable|integer|exists:connections,id',
            'status'            => ['nullable', Rule::in(self::STATUSES)],
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Meter::query()->with([
            'connection:id,location_code,customer_id',
            'connection.customer:id,customer_code,full_name',
        ]);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('meter_number', 'ilike', "%{$keyword}%")
                    ->orWhereHas('connection', fn ($q) => $q->where('location_code', 'ilike', "%{$keyword}%"));
            });
        }

        foreach (['connection_id', 'status'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }

        $query->orderBy('id', $validated['sort_direction'] ?? 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Active meters on a connection (?connection_id=) or by number (?keyword=), max 30.
    public function options(Request $request)
    {
        $query = Meter::query()
            ->with('connection:id,location_code,customer_id,zone_id', 'connection.customer:id,full_name', 'connection.zone:id,branch_id')
            ->whereNotNull('connection_id')
            ->where('status', 'active')
            ->orderBy('meter_number');

        if ($request->filled('connection_id')) {
            $query->where('connection_id', (int) $request->query('connection_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->query('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('meter_number', 'ilike', "%{$keyword}%")
                    ->orWhereHas('connection', fn ($q) => $q->where('location_code', 'ilike', "%{$keyword}%"));
            });
        }

        if ($request->filled('id')) {
            $query->orWhere('id', (int) $request->query('id'));
        }

        return response()->json([
            'data' => $query->limit(30)->get(['id', 'meter_number', 'connection_id', 'meter_size'])
                ->map(fn ($m) => [
                    'id'            => $m->id,
                    'meter_number'  => $m->meter_number,
                    'connection_id' => $m->connection_id,
                    // Its branch (a reading goes into that branch's period).
                    'branch_id'     => $m->connection?->zone?->branch_id,
                    'title'         => $m->meter_number
                        . ($m->connection ? " · {$m->connection->location_code}" : '')
                        . ($m->connection?->customer ? " · {$m->connection->customer->full_name}" : ''),
                ]),
        ], 200);
    }

    public function show(Meter $meter)
    {
        $meter->load([
            'connection:id,location_code,customer_id,zone_id',
            'connection.customer:id,customer_code,full_name',
            'connection.zone:id,code,name',
        ]);
        $readings = \App\Models\Billing\MeterReading::query()
            ->with(['billingPeriod:id,year,month', 'meter:id,meter_number'])
            ->latest('id')->limit(12)
            ->where('meter_id', $meter->id)
            ->get();

        return response()->json(['data' => $meter, 'readings' => $readings], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $request->validate($this->rules());
            $this->ensureSingleActiveMeter($validated);
            Meter::create($validated);

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Meter $meter)
    {
        return $this->attempt(function () use ($request, $meter) {
            $validated = $request->validate($this->rules($meter));
            $this->ensureSingleActiveMeter($validated, $meter);
            $meter->update($validated);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(Meter $meter)
    {
        return $this->attempt(function () use ($meter) {
            $meter->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    // One active meter per connection: replace the old one (status
    // replaced/removed) before activating a new one.
    private function ensureSingleActiveMeter(array $data, ?Meter $meter = null): void
    {
        if (($data['status'] ?? null) !== 'active' || empty($data['connection_id'])) {
            return;
        }

        $exists = Meter::where('connection_id', $data['connection_id'])
            ->where('status', 'active')
            ->when($meter, fn ($q) => $q->where('id', '!=', $meter->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'connection_id' => 'This connection already has an active meter. Mark it replaced or removed first.',
            ]);
        }
    }

    private function rules(?Meter $meter = null): array
    {
        return ['connection_id' => 'nullable|integer|exists:connections,id']
            + self::fieldRules($meter?->id);
    }

    // The fields of a meter other than its connection; also used when a
    // customer is saved together with its connections (CustomerController).
    public static function fieldRules(?int $ignoreId): array
    {
        return [
            'meter_number'      => ['required', 'string', 'max:50', Rule::unique('meters', 'meter_number')->ignore($ignoreId)],
            'meter_size'        => ['required', 'string', 'max:20', Rule::in(Lookup::codes('meter_size'))],
            'initial_reading'   => 'required|integer|min:0',
            'installed_at'      => 'nullable|date',
            'removed_at'        => 'nullable|date|after_or_equal:installed_at',
            'status'            => ['required', Rule::in(self::STATUSES)],
        ];
    }
}
