<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer\Connection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConnectionController extends Controller
{
    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'customer_id'       => 'nullable|integer|exists:customers,id',
            'zone_id'           => 'nullable|integer|exists:zones,id',
            'tariff_id'         => 'nullable|integer|exists:tariffs,id',
            'status'            => ['nullable', Rule::in(CustomerController::STATUSES)],
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Connection::query()->with([
            'customer:id,customer_code,full_name,phone,customer_type',
            'zone:id,code,name',
            'tariff:id,name',
            'activeMeter:id,connection_id,meter_number,meter_size',
        ]);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('location_code', 'ilike', "%{$keyword}%")
                    ->orWhereHas('customer', function ($q) use ($keyword) {
                        $q->where('customer_code', 'ilike', "%{$keyword}%")
                            ->orWhere('full_name', 'ilike', "%{$keyword}%");
                    })
                    ->orWhereHas('meters', fn ($q) => $q->where('meter_number', 'ilike', "%{$keyword}%"));
            });
        }

        foreach (['customer_id', 'zone_id', 'tariff_id', 'status'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }

        $query->orderBy('location_code', $validated['sort_direction'] ?? 'asc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Options, e.g. ?customer_id=5 or ?keyword=DIII-02 (max 30)
    public function options(Request $request)
    {
        $query = Connection::query()
            ->with('customer:id,customer_code,full_name')
            ->orderBy('location_code');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->query('customer_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->query('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('location_code', 'ilike', "%{$keyword}%")
                    ->orWhereHas('customer', fn ($q) => $q->where('full_name', 'ilike', "%{$keyword}%")
                        ->orWhere('customer_code', 'ilike', "%{$keyword}%"));
            });
        }

        if ($request->filled('id')) {
            $query->orWhere('id', (int) $request->query('id'));
        }

        return response()->json([
            'data' => $query->limit(30)->get(['id', 'location_code', 'customer_id'])
                ->map(fn ($c) => [
                    'id'            => $c->id,
                    'location_code' => $c->location_code,
                    'customer_id'   => $c->customer_id,
                    'title'         => $c->location_code . ($c->customer ? " - {$c->customer->full_name}" : ''),
                ]),
        ], 200);
    }

    public function show(Connection $connection)
    {
        $connection->load([
            'customer:id,customer_code,full_name,phone',
            'zone:id,code,name,branch_id',
            'zone.branch:id,code,name_kh',
            'tariff:id,name',
            'meters',
        ]);

        // Last readings of any of its meters, for the detail view.
        $readings = \App\Models\Billing\MeterReading::query()
            ->with(['billingPeriod:id,year,month', 'meter:id,meter_number'])
            ->latest('id')->limit(12)
            ->whereIn('meter_id', $connection->meters->pluck('id'))
            ->get();

        // The tariff its next invoice would use (override or automatic match).
        $tariff = \App\Models\Master\Tariff::resolveFor($connection, $connection->meters->firstWhere('status', 'active') ?? $connection->meters->first(), now());

        return response()->json([
            'data'            => $connection,
            'readings'        => $readings,
            'applied_tariff'  => $tariff ? ['id' => $tariff->id, 'name' => $tariff->name, 'automatic' => !$connection->tariff_id] : null,
        ], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $request->validate($this->rules());
            Connection::create($validated);

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Connection $connection)
    {
        return $this->attempt(function () use ($request, $connection) {
            $validated = $request->validate($this->rules($connection));
            $connection->update($validated);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(Connection $connection)
    {
        return $this->attempt(function () use ($connection) {
            $connection->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    private function rules(?Connection $connection = null): array
    {
        return ['customer_id' => 'required|integer|exists:customers,id']
            + self::fieldRules($connection?->id, request()->all());
    }

    // The fields of a connection other than its customer; also used when a
    // customer is saved together with its connections (CustomerController).
    public static function fieldRules(?int $ignoreId, array $input): array
    {
        return [
            'location_code'     => ['required', 'string', 'max:30', Rule::unique('connections', 'location_code')->ignore($ignoreId)],
            'zone_id'           => 'required|integer|exists:zones,id',
            // Empty = matched automatically (customer type, branch, zone, meter size).
            'tariff_id'         => 'nullable|integer|exists:tariffs,id',
            'latitude'          => 'nullable|numeric|between:-90,90',
            'longitude'         => 'nullable|numeric|between:-180,180',
            'connection_date'   => 'nullable|date',
            'status'            => ['required', Rule::in(CustomerController::STATUSES)],
        ] + Connection::addressRules($input);
    }
}
