<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\BillingPeriod;
use App\Models\Master\CompanySetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Support\CurrentBranch;
use Illuminate\Validation\Rule;

class BillingPeriodController extends Controller
{
    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'year'              => 'nullable|integer|min:2000|max:2100',
            'is_closed'         => 'nullable|in:0,1',
            'sort_direction'    => 'in:asc,desc',
        ] + \App\Support\ZoneFilter::rules());

        // Branch picked: that branch's periods. Zones picked: the periods of
        // their branches, whose readings, invoices and charges count only
        // those zones (sub-zones included).
        $zoneIds = \App\Support\ZoneFilter::ids($validated);
        $inZones = fn (string $relation) => fn ($q) => $q->when($zoneIds !== null,
            fn ($q) => $q->whereHas($relation, fn ($c) => $c->whereIn('zone_id', $zoneIds)));

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $direction = $validated['sort_direction'] ?? 'desc';
        $query = BillingPeriod::query()
            ->withCount([
                'readings' => $inZones('meter.connection'),
                'invoices' => $inZones('connection'),
            ])
            ->withSum(['invoices as invoiced_total' => fn ($q) => $inZones('connection')($q->billed())], 'current_charges')
            ->with('branch:id,code,name_kh')
            ->orderBy('year', $direction)
            ->orderBy('month', $direction)
            ->orderBy('branch_id');

        if (!empty($validated['branch_id'])) {
            $query->where('billing_periods.branch_id', $validated['branch_id']);
        } elseif ($zoneIds !== null) {
            $query->whereIn('billing_periods.branch_id', \App\Models\Master\Zone::whereIn('id', $zoneIds)->select('branch_id'));
        }

        if (!empty($validated['year'])) {
            $query->where('year', $validated['year']);
        }

        if (isset($validated['is_closed'])) {
            $query->where('is_closed', $validated['is_closed']);
        }

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // ?open_only=1&branch_id= . Working in one branch (assigned or picked in
    // the switcher): its periods, titled "03/2027". Across branches: every
    // branch's, titled "03/2027 · KN" (the branch code).
    public function options(Request $request)
    {
        $request->validate(['branch_id' => 'nullable|integer|exists:branches,id']);
        $query = BillingPeriod::query()->with('branch:id,code,name_kh,name_en')
            ->orderByDesc('year')->orderByDesc('month')->orderBy('branch_id');

        if ($request->boolean('open_only')) {
            $query->where('is_closed', false);
        }
        // all_branches=1: every branch the user works in, not only the current one.
        $allMine = $request->boolean('all_branches');
        if ($allMine) {
            $query->withoutGlobalScope('branch')
                ->when(CurrentBranch::locked(), fn ($q) => $q->whereIn('billing_periods.branch_id', CurrentBranch::allowedIds()));
        }
        if ($request->filled('branch_id')) {
            $query->where('billing_periods.branch_id', $request->integer('branch_id'));
        }
        $oneBranch = $request->filled('branch_id')
            || (CurrentBranch::id() && (!$allMine || count(CurrentBranch::allowedIds()) === 1));

        return response()->json([
            'data' => $query->limit(120)->get(['id', 'branch_id', 'year', 'month', 'is_closed'])
                ->map(fn ($p) => [
                    'id'        => $p->id,
                    'branch_id' => $p->branch_id,
                    'branch'    => $p->branch,
                    'year'      => $p->year,
                    'month'     => $p->month,
                    'is_closed' => $p->is_closed,
                    'title'     => $oneBranch || !$p->branch ? $p->label : "{$p->label} · {$p->branch->code}",
                ]),
        ], 200);
    }

    // Suggested dates for a month: the whole month, invoiced on the 8th of
    // the next month, due after the company's due_days (Settings).
    public function defaults(Request $request)
    {
        $validated = $request->validate([
            'year'      => 'required|integer|min:2000|max:2100',
            'month'     => 'required|integer|min:1|max:12',
            'branch_id' => 'nullable|integer|exists:branches,id',
        ]);

        $from = Carbon::create($validated['year'], $validated['month'], 1);
        $invoiceDate = $from->copy()->addMonth()->day(8);
        // The branch's own due days, else the company's.
        $branch = \App\Models\Master\Branch::find($validated['branch_id'] ?? CurrentBranch::id());
        $dueDays = $branch?->due_days ?? CompanySetting::current()->due_days ?? 10;

        return response()->json([
            'data' => [
                'period_from'           => $from->toDateString(),
                'period_to'             => $from->copy()->endOfMonth()->toDateString(),
                'invoice_date'          => $invoiceDate->toDateString(),
                'payment_start_date'    => $invoiceDate->toDateString(),
                'due_date'              => $invoiceDate->copy()->addDays($dueDays)->toDateString(),
            ],
        ], 200);
    }

    // ?branch_id=&zone_ids[]= : the counts and totals of those zones only
    // (same filter as the list).
    public function show(Request $request, BillingPeriod $billingPeriod)
    {
        $validated = $request->validate(\App\Support\ZoneFilter::rules());
        $zoneIds = \App\Support\ZoneFilter::ids($validated);
        $inZones = fn (string $relation) => fn ($q) => $q->when($zoneIds !== null,
            fn ($q) => $q->whereHas($relation, fn ($c) => $c->whereIn('zone_id', $zoneIds)));

        $billingPeriod->loadCount([
            'readings' => $inZones('meter.connection'),
            'invoices' => $inZones('connection'),
        ]);

        // Billed vs collected for the detail view (drafts and cancelled left out).
        $totals = $inZones('connection')($billingPeriod->invoices()->billed())
            ->selectRaw('coalesce(sum(total_due), 0) as billed, coalesce(sum(amount_paid), 0) as collected, coalesce(sum(consumption), 0) as consumption')
            ->first();

        $billingPeriod->load('branch:id,code,name_kh');

        return response()->json([
            'data'   => $billingPeriod,
            'totals' => [
                'billed'      => (int) $totals->billed,
                'collected'   => (int) $totals->collected,
                'consumption' => (int) $totals->consumption,
            ],
            // What the figures cover, e.g. "Branch …, Zones DI, DII" (empty = everything).
            'scope'  => $zoneIds !== null ? implode(', ', \App\Support\ZoneFilter::labels($validated)) : '',
        ], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            // Several branches picked: the same period (month and dates) for each.
            if ($request->filled('branch_ids')) {
                return $this->storeForBranches($request);
            }
            $validated = $request->validate($this->rules($request), $this->messages());
            BillingPeriod::create($validated);

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    // One period per branch picked, all or none (a branch that already has
    // the month stops it).
    private function storeForBranches(Request $request)
    {
        $validated = $request->validate([
            'branch_ids'   => 'required|array|min:1',
            'branch_ids.*' => 'integer|distinct|exists:branches,id',
        ] + \Illuminate\Support\Arr::except($this->rules($request), ['branch_id', 'month']) + [
            'month' => 'required|integer|min:1|max:12',
        ]);

        $branchIds = CurrentBranch::assignable($validated['branch_ids']);
        $taken = BillingPeriod::withoutGlobalScope('branch')
            ->whereIn('branch_id', $branchIds)
            ->where('year', $validated['year'])
            ->where('month', $validated['month'])
            ->with('branch:id,name_kh')
            ->get();
        if ($taken->isNotEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'branch_ids' => __('This branch already has a billing period for this month.')
                    . ' (' . $taken->map(fn ($p) => $p->branch?->name_kh)->filter()->implode(', ') . ')',
            ]);
        }

        $fields = \Illuminate\Support\Arr::except($validated, ['branch_ids']);
        \Illuminate\Support\Facades\DB::transaction(function () use ($branchIds, $fields) {
            foreach ($branchIds as $branchId) {
                BillingPeriod::create($fields + ['branch_id' => $branchId]);
            }
        });

        return response()->json([
            'message' => count($branchIds) > 1
                ? __('Created :count billing periods', ['count' => count($branchIds)])
                : 'Created successfully',
        ], 201);
    }

    public function update(Request $request, BillingPeriod $billingPeriod)
    {
        if ($billingPeriod->is_closed) {
            return response()->json(['error' => 'This billing period is closed.'], 422);
        }

        return $this->attempt(function () use ($request, $billingPeriod) {
            $validated = $request->validate($this->rules($request, $billingPeriod), $this->messages());

            // Its branch stays once it has readings or invoices (they're that branch's).
            if (empty($validated['branch_id'])) {
                unset($validated['branch_id']);
            } elseif ((int) $validated['branch_id'] !== $billingPeriod->branch_id
                && ($billingPeriod->readings()->exists() || $billingPeriod->invoices()->exists())) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'branch_id' => __('This period already has readings or invoices: its branch cannot change.'),
                ]);
            }
            $billingPeriod->update($validated);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    // Close (no more readings / invoices) or reopen a period.
    public function toggleClose(BillingPeriod $billingPeriod)
    {
        return $this->attempt(function () use ($billingPeriod) {
            $billingPeriod->update(['is_closed' => !$billingPeriod->is_closed]);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(BillingPeriod $billingPeriod)
    {
        return $this->attempt(function () use ($billingPeriod) {
            $billingPeriod->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    private function rules(Request $request, ?BillingPeriod $period = null): array
    {
        // One period per branch and month.
        $branchId = CurrentBranch::locked() ? CurrentBranch::id()
            : ($request->input('branch_id') ?: $period?->branch_id ?: CurrentBranch::id());

        return [
            'branch_id'             => $period ? 'nullable|integer|exists:branches,id' : $this->branchRule(),
            'year'                  => 'required|integer|min:2000|max:2100',
            'month'                 => [
                'required', 'integer', 'min:1', 'max:12',
                Rule::unique('billing_periods', 'month')
                    ->where('year', (int) $request->input('year'))
                    ->where('branch_id', (int) $branchId)
                    ->ignore($period?->id),
            ],
            'period_from'           => 'required|date',
            'period_to'             => 'required|date|after_or_equal:period_from',
            'invoice_date'          => 'required|date',
            'payment_start_date'    => 'required|date',
            'due_date'              => 'required|date|after_or_equal:invoice_date',
        ];
    }

    private function messages(): array
    {
        return ['month.unique' => __('This branch already has a billing period for this month.')];
    }
}
