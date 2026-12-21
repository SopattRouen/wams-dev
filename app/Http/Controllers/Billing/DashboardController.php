<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\BillingPeriod;
use App\Models\Billing\Invoice;
use App\Models\Billing\MeterReading;
use App\Models\Customer\Connection;
use App\Models\Customer\Meter;
use App\Models\Service\ServiceRequest;
use App\Support\ZoneFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Billing stats for the home page: one billing period (default: the latest
// one with readings) plus a 6-month trend and the overall arrears.
class DashboardController extends Controller
{
    private ?Collection $zones = null;
    private ?int $branchId = null;
    // The picked month's periods (one per branch shown).
    private ?Collection $periodIds = null;

    // Limit a query on invoices (or anything with a `connection`) to the zones picked.
    private function inZones($query, string $relation = 'connection')
    {
        return $query->when($this->zones !== null, fn ($q) => $q->whereHas($relation, fn ($c) => $c->whereIn('zone_id', $this->zones)));
    }

    private function serviceRequests(): int
    {
        return ServiceRequest::whereIn('status', ['open', 'in_progress'])
            ->when($this->zones !== null, fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('connection', fn ($c) => $c->whereIn('zone_id', $this->zones))
                // No connection: the customer's branch (when only a branch is picked).
                ->when($this->branchId, fn ($q) => $q->orWhere(fn ($q) => $q->whereNull('connection_id')
                    ->whereHas('customer', fn ($c) => $c->where('customers.branch_id', $this->branchId))))))
            ->count();
    }

    public function billing(Request $request)
    {
        $validated = $request->validate([
            'billing_period_id' => 'nullable|integer|exists:billing_periods,id',
        ] + ZoneFilter::rules());

        // Branch / zones picked: every figure is limited to connections in those
        // zones (null = all). The query builders below take it from here.
        $this->zones = ZoneFilter::ids($validated);
        $this->branchId = $validated['branch_id'] ?? null;

        // Each branch has its own periods; the dashboard works by month: the
        // period picked stands for its month, summed over the branches shown
        // (the picked branch, else all).
        $branchPeriods = fn () => BillingPeriod::query()
            ->when($this->branchId, fn ($q, $id) => $q->where('billing_periods.branch_id', $id));

        $period = !empty($validated['billing_period_id'])
            ? BillingPeriod::find($validated['billing_period_id'])
            : ($branchPeriods()->has('readings')->orderByDesc('year')->orderByDesc('month')->first()
                ?? $branchPeriods()->orderByDesc('year')->orderByDesc('month')->first());

        // One entry per month (open while any branch's period of it is open).
        $periods = $branchPeriods()->orderByDesc('year')->orderByDesc('month')->orderBy('branch_id')->limit(120)
            ->get(['id', 'year', 'month', 'is_closed'])
            ->groupBy(fn ($p) => $p->year * 100 + $p->month)
            ->take(24)
            ->map(fn ($same) => ['id' => $same->first()->id, 'title' => $same->first()->label, 'is_closed' => $same->every->is_closed])
            ->values();

        $arrears = $this->arrears();

        if (!$period) {
            return response()->json(['data' => [
                'period' => null, 'periods' => $periods, 'arrears' => $arrears,
                'open_service_requests' => $this->serviceRequests(),
            ]], 200);
        }

        // The month's periods (one per branch shown).
        $this->periodIds = $branchPeriods()->where('year', $period->year)->where('month', $period->month)->pluck('id');

        $today = now()->toDateString();
        $invoices = $this->inZones(Invoice::whereIn('invoices.billing_period_id', $this->periodIds)->billed());

        //:::::::::::::::::::::::::::::::::::: TOTALS FOR THE PERIOD
        $totals = (clone $invoices)->selectRaw('
                count(*) as invoices,
                coalesce(sum(current_charges), 0) as billed,
                coalesce(sum(total_due), 0) as total_due,
                coalesce(sum(amount_paid), 0) as collected,
                coalesce(sum(consumption), 0) as consumption
            ')->first();

        //:::::::::::::::::::::::::::::::::::: READING PROGRESS
        $metersToRead = Meter::where('status', 'active')
            ->whereHas('connection', fn ($q) => $q->where('status', 'active')
                ->when($this->zones !== null, fn ($q) => $q->whereIn('zone_id', $this->zones)))
            ->count();
        $readings = $this->inZones(MeterReading::whereIn('billing_period_id', $this->periodIds), 'meter.connection')->count();

        //:::::::::::::::::::::::::::::::::::: STATUS BREAKDOWN (overdue = past due & not fully paid)
        $statuses = (clone $invoices)
            ->selectRaw("
                case
                    when " . Invoice::UNPAID_SQL . " and exists (" . Invoice::NEXT_INVOICE_SQL . ") then 'carried'
                    when status in ('issued', 'partially_paid') and due_date < ? then 'overdue'
                    else status
                end as shown_status,
                count(*) as n,
                coalesce(sum(total_due - amount_paid), 0) as owed
            ", [$today])
            ->groupBy('shown_status')
            ->get()
            ->map(fn ($r) => ['status' => $r->shown_status, 'count' => (int) $r->n, 'remaining' => (int) $r->owed]);

        //:::::::::::::::::::::::::::::::::::: BY ZONE
        $byZone = (clone $invoices)
            ->join('connections', 'connections.id', '=', 'invoices.connection_id')
            ->join('zones', 'zones.id', '=', 'connections.zone_id')
            ->selectRaw('zones.code as zone, count(*) as invoices, sum(invoices.consumption) as consumption,
                sum(invoices.current_charges) as billed, sum(invoices.amount_paid) as collected')
            ->groupBy('zones.code')
            ->orderBy('zones.code')
            ->get()
            ->map(fn ($r) => [
                'zone' => $r->zone,
                'invoices' => (int) $r->invoices,
                'consumption' => (int) $r->consumption,
                'billed' => (int) $r->billed,
                'collected' => (int) $r->collected,
            ]);

        //:::::::::::::::::::::::::::::::::::: COLLECTED BY CHANNEL (payments on this period's invoices)
        $byChannel = DB::table('payment_allocations')
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->join('payment_channels', 'payment_channels.id', '=', 'payments.payment_channel_id')
            ->join('invoices', 'invoices.id', '=', 'payment_allocations.invoice_id')
            ->whereIn('invoices.billing_period_id', $this->periodIds)
            ->where('payments.status', 'completed')
            ->when(\App\Support\CurrentBranch::id(), fn ($q, $branchId) => $q->where('invoices.branch_id', $branchId))
            ->when($this->zones !== null, fn ($q) => $q->join('connections', 'connections.id', '=', 'invoices.connection_id')
                ->whereIn('connections.zone_id', $this->zones))
            ->selectRaw('payment_channels.name as channel, count(distinct payments.id) as payments, sum(payment_allocations.amount) as amount')
            ->groupBy('payment_channels.name')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($r) => ['channel' => $r->channel, 'payments' => (int) $r->payments, 'amount' => (int) $r->amount]);

        return response()->json(['data' => [
            'period'  => [
                'id'           => $period->id,
                'title'        => $period->label,
                'is_closed'    => $period->is_closed,
                'invoice_date' => $period->invoice_date?->toDateString(),
                'due_date'     => $period->due_date?->toDateString(),
            ],
            'periods' => $periods,
            'totals'  => [
                'invoices'        => (int) $totals->invoices,
                'billed'          => (int) $totals->billed,
                'total_due'       => (int) $totals->total_due,
                'collected'       => (int) $totals->collected,
                'remaining'       => (int) $totals->total_due - (int) $totals->collected,
                'collection_rate' => $totals->total_due > 0 ? round($totals->collected * 100 / $totals->total_due, 1) : 0,
                'consumption'     => (int) $totals->consumption,
                'avg_consumption' => $totals->invoices > 0 ? round($totals->consumption / $totals->invoices, 1) : 0,
            ],
            'readings' => [
                'done'    => $readings,
                'total'   => $metersToRead,
                'pending' => max(0, $metersToRead - $readings),
                'not_invoiced' => $this->inZones(MeterReading::whereIn('billing_period_id', $this->periodIds), 'meter.connection')->whereDoesntHave('invoice')->count(),
            ],
            'statuses'   => $statuses,
            'by_zone'    => $byZone,
            'by_channel' => $byChannel,
            'trend'      => $this->trend($period),
            'arrears'    => $arrears,
            'open_service_requests' => $this->serviceRequests(),
        ]], 200);
    }

    // The 6 months up to this one (every branch shown summed): billed,
    // collected and consumption per month.
    private function trend(BillingPeriod $period): array
    {
        return $this->inZones(Invoice::query()->billed())
            ->join('billing_periods as tp', 'tp.id', '=', 'invoices.billing_period_id')
            ->when($this->branchId, fn ($q, $id) => $q->where('tp.branch_id', $id))
            ->whereRaw('(tp.year * 100 + tp.month) <= ?', [$period->year * 100 + $period->month])
            ->selectRaw('tp.year, tp.month, sum(invoices.current_charges) as billed, sum(invoices.amount_paid) as collected, sum(invoices.consumption) as consumption')
            ->groupBy('tp.year', 'tp.month')
            ->orderByDesc('tp.year')->orderByDesc('tp.month')
            ->limit(6)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($p) => [
                'title'       => sprintf('%02d/%d', $p->month, $p->year),
                'billed'      => (int) $p->billed,
                'collected'   => (int) $p->collected,
                'consumption' => (int) $p->consumption,
            ])
            ->all();
    }

    // What customers owe now: each connection's latest invoice carries its
    // whole balance, so only those are summed.
    private function arrears(): array
    {
        $latest = $this->inZones(Invoice::query())
            ->join('billing_periods', 'billing_periods.id', '=', 'invoices.billing_period_id')
            ->billed()
            ->selectRaw('distinct on (invoices.connection_id) invoices.id')
            ->orderBy('invoices.connection_id')
            ->orderByDesc('billing_periods.year')
            ->orderByDesc('billing_periods.month');

        $owing = Invoice::whereIn('id', $latest)->whereColumn('amount_paid', '<', 'total_due');

        $top = (clone $owing)
            ->with('customer:id,customer_code,full_name,phone')
            ->orderByRaw('(total_due - amount_paid) desc')
            ->limit(5)
            ->get(['id', 'invoice_number', 'customer_id', 'location_code', 'total_due', 'amount_paid', 'due_date'])
            ->map(fn ($i) => [
                'invoice_id'     => $i->id,
                'invoice_number' => $i->invoice_number,
                'customer_id'    => $i->customer_id,
                'customer'       => $i->customer?->full_name,
                'customer_code'  => $i->customer?->customer_code,
                'phone'          => $i->customer?->phone,
                'location_code'  => $i->location_code,
                'remaining'      => $i->total_due - $i->amount_paid,
                'due_date'       => $i->due_date?->toDateString(),
            ]);

        return [
            'amount'      => (int) (clone $owing)->sum(DB::raw('total_due - amount_paid')),
            'connections' => (clone $owing)->count(),
            'active_connections' => Connection::where('status', 'active')
                ->when($this->zones !== null, fn ($q) => $q->whereIn('zone_id', $this->zones))->count(),
            'top'         => $top,
        ];
    }
}
