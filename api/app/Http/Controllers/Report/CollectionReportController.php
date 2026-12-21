<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Billing\BillingPeriod;
use App\Models\Billing\Payment;
use App\Services\ExcelExportHelper;
use Carbon\Carbon;
use App\Support\ZoneFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Monthly collection report: the money received (completed payments) in a
 * calendar month, broken down by day, channel, cashier, zone and by the bill
 * month it paid for (current bills vs older arrears).
 *
 * Everything is summed from payment_allocations (a payment's amount is always
 * fully allocated to invoices), so the zone filter and the zone / bill-month
 * breakdowns stay consistent with the totals.
 */
class CollectionReportController extends Controller
{
    public function collection(Request $request)
    {
        $filters = $this->filters($request);

        return response()->json([
            'data'    => $this->build($filters),
            // Accounts that have received payments (the cashier filter).
            'cashiers' => DB::table('payments as p')
                ->join('users as u', 'u.id', '=', 'p.entered_by')
                ->when(\App\Support\CurrentBranch::id(), fn ($q, $branchId) => $q->where('p.branch_id', $branchId))
                ->when(!empty($filters['branch_id']), fn ($q) => $q->where('p.branch_id', $filters['branch_id']))
                ->distinct()
                ->orderBy('u.name')
                ->get(['u.id', 'u.name']),
            // For the printed report's header.
            'company' => \App\Models\Master\CompanySetting::current(),
            'branch'  => !empty($filters['branch_id'])
                ? \App\Models\Master\Branch::find($filters['branch_id'])
                : \App\Support\CurrentBranch::branch(),
        ], 200);
    }

    public function export(Request $request)
    {
        try {
            $filters = $this->filters($request);
            $r = $this->build($filters, withPayments: true);
            $money = '#,##0';

            $info = [
                ['label' => 'Report', 'value' => 'Monthly Collection Report'],
                ['label' => 'Month', 'value' => $r['month']['title'] . " ({$r['month']['from']} → {$r['month']['to']})"],
                ['label' => 'Filters', 'value' => $r['filter_label'] ?: 'None'],
                ['label' => 'Exported At', 'value' => now()->format('Y-m-d H:i:s')],
            ];
            $s = $r['summary'];

            $sheets = [
                [
                    'title' => 'Summary',
                    'info' => $info,
                    'columns' => [['key' => 'label', 'label' => 'Item'], ['key' => 'value', 'label' => 'Value', 'format' => $money]],
                    'data' => [
                        ['label' => 'Total collected (riel)', 'value' => $s['collected']],
                        ['label' => 'Payments', 'value' => $s['payments']],
                        ['label' => 'Customers who paid', 'value' => $s['customers']],
                        ['label' => 'Average payment (riel)', 'value' => $s['average']],
                        ['label' => 'Previous month collected (riel)', 'value' => $s['previous_collected']],
                        ['label' => 'Change vs previous month (%)', 'value' => $s['change_pct']],
                        ['label' => 'Reversed payments', 'value' => $s['reversed_count']],
                        ['label' => 'Reversed amount (riel)', 'value' => $s['reversed_amount']],
                    ],
                ],
                $this->sheet('By Day', $info, $r['by_day'], [['key' => 'date', 'label' => 'Date']]),
                $this->sheet('By Channel', $info, $r['by_channel'], [['key' => 'name', 'label' => 'Channel']]),
                $this->sheet('By Cashier', $info, $r['by_cashier'], [['key' => 'name', 'label' => 'Cashier']]),
                $this->sheet('By Branch', $info, $r['by_branch'], [['key' => 'name', 'label' => 'Branch']]),
                $this->sheet('By Zone', $info, $r['by_zone'], [['key' => 'name', 'label' => 'Zone']]),
                $this->sheet('By Bill Month', $info, $r['by_bill_month'], [['key' => 'name', 'label' => 'Bill Month']]),
                [
                    'title' => 'Payments',
                    'info' => $info,
                    'columns' => [
                        ['key' => 'payment_date', 'label' => 'Date'],
                        ['key' => 'receipt_number', 'label' => 'Receipt No.'],
                        ['key' => 'customer_code', 'label' => 'Customer ID'],
                        ['key' => 'customer', 'label' => 'Customer'],
                        ['key' => 'invoices', 'label' => 'Invoices'],
                        ['key' => 'zones', 'label' => 'Zone'],
                        ['key' => 'channel', 'label' => 'Channel'],
                        ['key' => 'reference_number', 'label' => 'Reference'],
                        ['key' => 'cashier', 'label' => 'Cashier'],
                        ['key' => 'amount', 'label' => 'Amount (riel)', 'format' => $money],
                    ],
                    'data' => $r['payments'],
                    'totals' => ['payment_date' => 'Total', 'amount' => $s['collected']],
                ],
            ];

            return response()->json([
                'data'     => ExcelExportHelper::sheetsToBase64($sheets),
                'filename' => 'collection-report-' . $r['month']['key'] . '-' . now()->format('His') . '.xlsx',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => 'Failed to export the report'], 500);
        }
    }

    //:::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: BUILD

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'year'                  => 'required|integer|min:2000|max:2100',
            'month'                 => 'required|integer|min:1|max:12',
            'payment_channel_id'    => 'nullable|integer|exists:payment_channels,id',
            // The account that received the payments.
            'cashier'               => 'nullable|integer|exists:users,id',
        ] + ZoneFilter::rules());
        // Zones picked (with sub-zones) → their ids; else null (branch_id, if any, filters by the payment's branch).
        $validated['zones'] = (!empty($validated['zone_ids']) || !empty($validated['zone_id'])) ? ZoneFilter::ids($validated) : null;

        $from = Carbon::create($validated['year'], $validated['month'], 1)->startOfDay();

        return $validated + ['from' => $from, 'to' => $from->copy()->endOfMonth()];
    }

    // payment_allocations × payments × invoices × connections × zones (+ period, channel, cashier) for one date range.
    private function base(array $f, Carbon $from, Carbon $to, string $status = 'completed')
    {
        return DB::table('payment_allocations as pa')
            ->join('payments as p', 'p.id', '=', 'pa.payment_id')
            ->join('invoices as i', 'i.id', '=', 'pa.invoice_id')
            ->join('connections as c', 'c.id', '=', 'i.connection_id')
            ->join('zones as z', 'z.id', '=', 'c.zone_id')
            ->join('billing_periods as bp', 'bp.id', '=', 'i.billing_period_id')
            ->join('payment_channels as pc', 'pc.id', '=', 'p.payment_channel_id')
            ->leftJoin('employees as e', 'e.id', '=', 'p.received_by')
            ->leftJoin('users as u', 'u.id', '=', 'p.entered_by')
            ->leftJoin('branches as br', 'br.id', '=', 'p.branch_id')
            ->where('p.status', $status)
            // The current branch (a branch user's, or the one picked in the switcher).
            ->when(\App\Support\CurrentBranch::id(), fn ($q, $branchId) => $q->where('p.branch_id', $branchId))
            // The branch picked: payments received in it.
            ->when(!empty($f['branch_id']), fn ($q) => $q->where('p.branch_id', $f['branch_id']))
            ->whereBetween('p.payment_date', [$from, $to])
            ->when($f['zones'] !== null, fn ($q) => $q->whereIn('z.id', $f['zones']))
            ->when(!empty($f['payment_channel_id']), fn ($q) => $q->where('p.payment_channel_id', $f['payment_channel_id']))
            ->when(!empty($f['cashier']), fn ($q) => $q->where('p.entered_by', $f['cashier']));
    }

    private function build(array $f, bool $withPayments = false): array
    {
        $from = $f['from'];
        $to = $f['to'];
        $base = fn () => $this->base($f, $from, $to);
        $metrics = 'count(distinct p.id) as payments, coalesce(sum(pa.amount), 0) as amount';

        //:::::::::::::::::::::::::::::::::::: SUMMARY
        $totals = $base()->selectRaw("$metrics, count(distinct p.customer_id) as customers")->first();
        $prevFrom = $from->copy()->subMonthNoOverflow()->startOfMonth();
        $previous = (int) $this->base($f, $prevFrom, $prevFrom->copy()->endOfMonth())->sum('pa.amount');
        $reversed = $this->base($f, $from, $to, 'reversed')->selectRaw($metrics)->first();
        $collected = (int) $totals->amount;

        $group = fn ($select, $groupBy, $orderBy) => $base()
            ->selectRaw("$select, $metrics")
            ->groupByRaw($groupBy)
            ->orderByRaw($orderBy)
            ->get()
            ->map(fn ($r) => (array) $r + [
                'share' => $collected ? round($r->amount * 100 / $collected, 1) : 0,
            ])
            ->map(function ($r) {
                $r['payments'] = (int) $r['payments'];
                $r['amount'] = (int) $r['amount'];
                return $r;
            })
            ->values()
            ->all();

        //:::::::::::::::::::::::::::::::::::: BY DAY (every day of the month, zeros included)
        $days = collect($group("to_char(p.payment_date, 'YYYY-MM-DD') as date", '1', '1'))->keyBy('date');
        $byDay = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $key = $d->toDateString();
            $byDay[] = $days[$key] ?? ['date' => $key, 'payments' => 0, 'amount' => 0, 'share' => 0];
        }

        $report = [
            'month' => [
                'key'   => $from->format('Y-m'),
                'title' => $from->format('m/Y'),
                'from'  => $from->toDateString(),
                'to'    => $to->toDateString(),
            ],
            'filter_label' => $this->filterLabel($f),
            'summary' => [
                'collected'          => $collected,
                'payments'           => (int) $totals->payments,
                'customers'          => (int) $totals->customers,
                'average'            => $totals->payments ? (int) round($collected / $totals->payments) : 0,
                'previous_collected' => $previous,
                'change_pct'         => $previous ? round(($collected - $previous) * 100 / $previous, 1) : null,
                'reversed_count'     => (int) $reversed->payments,
                'reversed_amount'    => (int) $reversed->amount,
                'best_day'           => collect($byDay)->sortByDesc('amount')->first(),
            ],
            'by_day' => $byDay,
            'by_channel' => $group(
                'pc.name as name',
                'pc.name, pc.sort_order',
                'pc.sort_order'
            ),
            'by_cashier' => $group(
                "coalesce(u.name, e.full_name, '-') as name",
                "coalesce(u.name, e.full_name, '-')",
                'sum(pa.amount) desc'
            ),
            'by_branch' => $group(
                "coalesce(br.name_kh, '-') as name",
                "coalesce(br.name_kh, '-'), br.sort_order",
                'br.sort_order'
            ),
            'by_zone' => $group(
                'z.code as name',
                'z.code',
                'z.code'
            ),
            'by_bill_month' => $group(
                "lpad(bp.month::text, 2, '0') || '/' || bp.year as name, bp.year, bp.month",
                'bp.year, bp.month',
                'bp.year desc, bp.month desc'
            ),
        ];

        if ($withPayments) {
            $report['payments'] = $this->paymentRows($f, $from, $to);
        }

        return $report;
    }

    // One row per payment (its allocations folded into one line).
    private function paymentRows(array $f, Carbon $from, Carbon $to): array
    {
        $ids = $this->base($f, $from, $to)->distinct()->pluck('p.id');

        return Payment::whereIn('id', $ids)
            ->with([
                'customer:id,customer_code,full_name',
                'paymentChannel:id,name',
                'receiver:id,full_name',
                'enteredByUser:id,name',
                'allocations.invoice:id,invoice_number,connection_id',
                'allocations.invoice.connection:id,zone_id',
                'allocations.invoice.connection.zone:id,code',
            ])
            ->orderBy('payment_date')
            ->get()
            ->map(fn (Payment $p) => [
                'payment_date'     => $p->payment_date?->format('Y-m-d H:i'),
                'receipt_number'   => $p->receipt_number,
                'customer_code'    => $p->customer?->customer_code,
                'customer'         => $p->customer?->full_name,
                'invoices'         => $p->allocations->pluck('invoice.invoice_number')->filter()->implode(', '),
                'zones'            => $p->allocations->pluck('invoice.connection.zone.code')->filter()->unique()->implode(', '),
                'channel'          => $p->paymentChannel?->name,
                'reference_number' => $p->reference_number,
                'cashier'          => $p->enteredByUser?->name ?? $p->receiver?->full_name,
                'amount'           => $p->amount,
            ])
            ->all();
    }

    private function filterLabel(array $f): string
    {
        $parts = ZoneFilter::labels($f);
        if (!empty($f['payment_channel_id'])) {
            $parts[] = 'Channel ' . DB::table('payment_channels')->where('id', $f['payment_channel_id'])->value('name');
        }
        if (!empty($f['cashier'])) {
            $parts[] = 'Cashier ' . DB::table('users')->where('id', $f['cashier'])->value('name');
        }

        return implode(', ', $parts);
    }

    private function sheet(string $title, array $info, array $rows, array $firstColumns): array
    {
        return [
            'title'   => $title,
            'info'    => $info,
            'columns' => array_merge($firstColumns, [
                ['key' => 'payments', 'label' => 'Payments'],
                ['key' => 'amount', 'label' => 'Amount (riel)', 'format' => '#,##0'],
                ['key' => 'share', 'label' => 'Share (%)'],
            ]),
            'data'    => $rows,
            'totals'  => [
                $firstColumns[0]['key'] => 'Total',
                'payments' => array_sum(array_column($rows, 'payments')),
                'amount'   => array_sum(array_column($rows, 'amount')),
            ],
        ];
    }
}
