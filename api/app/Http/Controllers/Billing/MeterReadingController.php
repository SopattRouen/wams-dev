<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\BillingPeriod;
use App\Models\Billing\MeterReading;
use App\Models\Customer\Meter;
use App\Services\InvoiceGenerator;
use App\Models\Master\Lookup;
use App\Support\ZoneFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MeterReadingController extends Controller
{

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'billing_period_id' => 'nullable|integer|exists:billing_periods,id',
            'reading_type'      => ['nullable', Rule::in(Lookup::codes('reading_type'))],
            'read_by'           => 'nullable|integer|exists:employees,id',
            'progress'          => 'nullable|in:pending,read',
        ] + ZoneFilter::rules());
        $validated['zones'] = ZoneFilter::ids($validated);

        // A period chosen: every meter to read in it, the ones still waiting
        // for their reading first (unless only read ones, a type or a reader is asked).
        if (!empty($validated['billing_period_id']) && empty($validated['reading_type']) && empty($validated['read_by'])
            && ($validated['progress'] ?? null) !== 'read') {
            return $this->periodList($validated);
        }

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = MeterReading::query()->with([
            'meter:id,meter_number,connection_id',
            'meter.connection:id,location_code,customer_id,zone_id',
            'meter.connection.customer:id,customer_code,full_name',
            'billingPeriod:id,year,month,is_closed',
            'reader:id,full_name',
            'enteredByUser:id,name',
            'invoice:id,meter_reading_id,invoice_number,status',
        ]);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->whereHas('meter', function ($q) use ($keyword) {
                $q->where('meter_number', 'ilike', "%{$keyword}%")
                    ->orWhereHas('connection', function ($q) use ($keyword) {
                        $q->where('location_code', 'ilike', "%{$keyword}%")
                            ->orWhereHas('customer', fn ($q) => $q->where('full_name', 'ilike', "%{$keyword}%")
                                ->orWhere('customer_code', 'ilike', "%{$keyword}%"));
                    });
            });
        }

        if ($validated['zones'] !== null) {
            $query->whereHas('meter.connection', fn ($q) => $q->whereIn('zone_id', $validated['zones']));
        }

        foreach (['billing_period_id', 'reading_type', 'read_by'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }

        $query->orderBy('id', $validated['sort_direction'] ?? 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // The previous reading a new reading starts from (?meter_id=&billing_period_id=).
    public function previous(Request $request)
    {
        $validated = $request->validate([
            'meter_id'          => 'required|integer|exists:meters,id',
            'billing_period_id' => 'nullable|integer|exists:billing_periods,id',
        ]);

        $meter = Meter::findOrFail($validated['meter_id']);

        return response()->json([
            'data' => ['previous_reading' => $meter->previousReadingFor($validated['billing_period_id'] ?? null)],
        ], 200);
    }

    /**
     * The meter readings list for one period, one row per customer: each row
     * has the customer's meters to read in it (meters[]), each with its
     * reading or waiting for one (pending: true, previous reading ready).
     * Customers with a meter still waiting come first, then in walking order
     * (zone, location). The pending count in meta counts meters.
     */
    private function periodList(array $validated)
    {
        $period = BillingPeriod::findOrFail($validated['billing_period_id']);
        $readSql = 'exists (select 1 from meter_readings r where r.meter_id = meters.id and r.billing_period_id = ?)';
        $onlyPending = ($validated['progress'] ?? null) === 'pending';

        // The period's meters (zones, keyword, waiting only), with where they are.
        $meters = function () use ($period, $validated, $readSql, $onlyPending) {
            $query = $this->expectedMeters($period, $validated['zones'])
                ->join('connections as c', 'c.id', '=', 'meters.connection_id')
                ->leftJoin('zones as z', 'z.id', '=', 'c.zone_id');
            if ($onlyPending) {
                $query->whereRaw("not {$readSql}", [$period->id]);
            }

            return $query;
        };

        $matching = $meters();
        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $matching->where(function ($q) use ($keyword) {
                $q->where('meters.meter_number', 'ilike', "%{$keyword}%")
                    ->orWhere('c.location_code', 'ilike', "%{$keyword}%")
                    ->orWhereHas('connection.customer', fn ($q) => $q->where('full_name', 'ilike', "%{$keyword}%")
                        ->orWhere('customer_code', 'ilike', "%{$keyword}%"));
            });
        }

        // Waiting meters of the customers shown (all their meters, like the rows).
        $pendingCount = $meters()
            ->whereIn('c.customer_id', (clone $matching)->select('c.customer_id'))
            ->whereRaw("not {$readSql}", [$period->id])
            ->count();

        // One page of customers (any of their meters matching).
        $page = $matching
            ->selectRaw("c.customer_id, bool_or(not {$readSql}) as has_pending, min(z.code) as zone_code, min(c.location_code) as location_code", [$period->id])
            ->groupBy('c.customer_id')
            ->orderByRaw('has_pending desc')
            ->orderBy('zone_code')
            ->orderBy('location_code')
            ->orderBy('c.customer_id')
            ->paginate($validated['per_page'] ?? 10);
        $customerIds = collect($page->items())->pluck('customer_id');

        // All their meters of the period, in walking order.
        $list = $meters()
            ->whereIn('c.customer_id', $customerIds)
            ->with([
                'connection:id,location_code,customer_id,zone_id',
                'connection.customer:id,customer_code,full_name',
            ])
            ->select('meters.*')
            ->orderBy('z.code')
            ->orderBy('c.location_code')
            ->orderBy('meters.id')
            ->get();

        $meterIds = $list->pluck('id');
        $readings = MeterReading::query()
            ->where('billing_period_id', $period->id)
            ->whereIn('meter_id', $meterIds)
            ->with([
                'meter:id,meter_number,connection_id',
                'meter.connection:id,location_code,customer_id,zone_id',
                'meter.connection.customer:id,customer_code,full_name',
                'billingPeriod:id,year,month,is_closed',
                'reader:id,full_name',
                'enteredByUser:id,name',
                'invoice:id,meter_reading_id,invoice_number,status',
            ])
            ->get()
            ->keyBy('meter_id');
        $previous = $this->previousReadings($meterIds, $period);
        $periodInfo = $period->only(['id', 'year', 'month', 'is_closed']);

        $line = fn (Meter $meter) => $readings->get($meter->id) ?? [
            'id'                => null,
            'pending'           => true,
            'meter_id'          => $meter->id,
            'billing_period_id' => $period->id,
            'meter'             => [
                'id'            => $meter->id,
                'meter_number'  => $meter->meter_number,
                'connection_id' => $meter->connection_id,
                'connection'    => $meter->connection,
            ],
            'billing_period'    => $periodInfo,
            'previous_reading'  => (int) ($previous[$meter->id] ?? $meter->initial_reading),
            'current_reading'   => null,
            'consumption'       => null,
            'reading_type'      => null,
            'reading_date'      => null,
            'reader'            => null,
            'entered_by_user'   => null,
            'invoice'           => null,
            'photo_path'        => null,
        ];

        $byCustomer = $list->groupBy(fn (Meter $m) => $m->connection->customer_id);
        $rows = $customerIds->map(function ($customerId) use ($byCustomer, $line, $periodInfo) {
            $lines = $byCustomer->get($customerId, collect())->map($line)->values();

            return [
                'id'             => $customerId,
                'customer'       => $byCustomer->get($customerId)?->first()?->connection?->customer,
                'billing_period' => $periodInfo,
                'pending'        => $lines->where('pending', true)->count(),
                'meters'         => $lines,
            ];
        });

        return response()->json([
            'data' => $rows->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
                'last_page'    => $page->lastPage(),
                'pending'      => $pendingCount,
                // Rows are customers (meters[] inside), not readings.
                'grouped'      => true,
            ],
        ], 200);
    }

    // Meters to read in a period (of its branch): active meters of active or suspended
    // connections installed by the end of the period, plus any meter that
    // already has a reading in it (e.g. one replaced since). Optionally only
    // some zones (ZoneFilter::ids: null = all).
    private function expectedMeters(BillingPeriod $period, ?\Illuminate\Support\Collection $zoneIds = null)
    {
        return Meter::query()
            ->whereHas('connection', function ($q) use ($zoneIds, $period) {
                if ($zoneIds !== null) {
                    $q->whereIn('zone_id', $zoneIds);
                }
                // Only the meters of the period's branch.
                $q->whereHas('zone', fn ($z) => $z->where('zones.branch_id', $period->branch_id));
            })
            ->where(function ($q) use ($period) {
                $q->where(function ($q) use ($period) {
                    $q->where('meters.status', 'active')
                        ->whereHas('connection', fn ($c) => $c->whereIn('status', ['active', 'suspended']))
                        ->where(fn ($d) => $d->whereNull('meters.installed_at')->orWhereDate('meters.installed_at', '<=', $period->period_to));
                })->orWhereHas('readings', fn ($r) => $r->where('billing_period_id', $period->id));
            });
    }

    // Each meter's last reading before the period: meter_id => current_reading.
    private function previousReadings($meterIds, BillingPeriod $period)
    {
        return DB::table('meter_readings as mr')
            ->join('billing_periods as bp', 'bp.id', '=', 'mr.billing_period_id')
            ->whereIn('mr.meter_id', $meterIds)
            ->whereRaw('(bp.year * 100 + bp.month) < ?', [$period->year * 100 + $period->month])
            ->selectRaw('distinct on (mr.meter_id) mr.meter_id, mr.current_reading')
            ->orderBy('mr.meter_id')
            ->orderByRaw('bp.year desc, bp.month desc')
            ->pluck('current_reading', 'meter_id');
    }

    public function show(MeterReading $meterReading)
    {
        $meterReading->load([
            'meter:id,meter_number,connection_id',
            'meter.connection:id,location_code,customer_id,zone_id',
            'meter.connection.customer:id,customer_code,full_name',
            // Where it is: the zone and its branch (the detail's chip and field).
            'meter.connection.zone:id,code,name,branch_id,parent_id',
            'meter.connection.zone.branch:id,code,name_kh',
            'billingPeriod:id,branch_id,year,month,is_closed',
            'reader:id,full_name',
            'enteredByUser:id,name',
            'invoice:id,meter_reading_id,invoice_number,total_due,status',
        ]);

        return response()->json(['data' => $meterReading], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $this->validated($request);

            $reading = new MeterReading(collect($validated)->except(['photo', 'remove_photo'])->all());
            // Who entered it: the logged-in account (and its staff record, if any).
            $reading->entered_by = auth()->id();
            $reading->read_by = auth()->user()?->employee?->id;
            if ($request->hasFile('photo')) {
                $reading->photo_path = $request->file('photo')->store('meter-readings', 'public');
            }
            $reading->save();
            $this->draft($reading);

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    // POST (multipart) so the photo can be uploaded with the form.
    public function update(Request $request, MeterReading $meterReading)
    {
        return $this->attempt(function () use ($request, $meterReading) {
            $this->ensureEditable($meterReading);
            $validated = $this->validated($request, $meterReading);

            if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
                if ($meterReading->photo_path) {
                    Storage::disk('public')->delete($meterReading->photo_path);
                }
                $meterReading->photo_path = $request->hasFile('photo')
                    ? $request->file('photo')->store('meter-readings', 'public')
                    : null;
            }

            $meterReading->fill(collect($validated)->except(['photo', 'remove_photo'])->all())->save();
            $this->draft($meterReading);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(MeterReading $meterReading)
    {
        return $this->attempt(function () use ($meterReading) {
            $this->ensureEditable($meterReading);

            $photo = $meterReading->photo_path;
            if ($draft = $meterReading->invoice()->where('status', 'draft')->first()) {
                app(InvoiceGenerator::class)->deleteDraft($draft);
            }
            $meterReading->delete();
            if ($photo) {
                Storage::disk('public')->delete($photo);
            }

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    // A saved reading gets (or refreshes) its draft invoice for the accountant.
    private function draft(MeterReading $reading): void
    {
        app(InvoiceGenerator::class)->draftFor($reading->fresh());
    }

    // Readings are locked once invoiced (issued) or once their period is closed.
    private function ensureEditable(MeterReading $reading): void
    {
        if ($reading->billingPeriod?->is_closed) {
            throw ValidationException::withMessages(['billing_period_id' => 'This billing period is closed.']);
        }

        if ($reading->invoice()->billed()->exists()) {
            throw ValidationException::withMessages(['meter_id' => 'This reading is already invoiced. Delete the invoice first.']);
        }
    }

    private function validated(Request $request, ?MeterReading $reading = null): array
    {
        $validated = $request->validate([
            'meter_id'          => [
                'required', 'integer', 'exists:meters,id',
                Rule::unique('meter_readings', 'meter_id')
                    ->where('billing_period_id', (int) $request->input('billing_period_id'))
                    ->ignore($reading?->id),
            ],
            'billing_period_id' => 'required|integer|exists:billing_periods,id',
            'previous_reading'  => 'required|integer|min:0',
            'current_reading'   => 'required|integer|min:0|gte:previous_reading',
            'reading_date'      => 'required|date',
            'reading_type'      => ['required', Rule::in(Lookup::codes('reading_type'))],
            'notes'             => 'nullable|string',
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10000',
            'remove_photo'      => 'nullable|boolean',
        ], [
            'meter_id.unique' => 'This meter already has a reading for this billing period.',
        ]);

        $period = BillingPeriod::withoutGlobalScope('branch')->find($validated['billing_period_id']);
        if ($period?->is_closed) {
            throw ValidationException::withMessages(['billing_period_id' => 'This billing period is closed.']);
        }

        // The period must be the meter's branch's own.
        $meterBranch = Meter::whereKey($validated['meter_id'])
            ->join('connections as c', 'c.id', '=', 'meters.connection_id')
            ->join('zones as z', 'z.id', '=', 'c.zone_id')
            ->value('z.branch_id');
        if ($period && $meterBranch && (int) $meterBranch !== (int) $period->branch_id) {
            throw ValidationException::withMessages(['billing_period_id' => __('This billing period belongs to another branch than the meter.')]);
        }

        $validated['consumption'] = $validated['current_reading'] - $validated['previous_reading'];

        return $validated;
    }
}
