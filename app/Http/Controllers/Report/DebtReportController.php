<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Billing\Invoice;
use App\Services\ExcelExportHelper;
use Carbon\Carbon;
use App\Models\Master\Lookup;
use App\Support\ZoneFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Outstanding debt report: what every connection owes today, and how old it is.
 *
 * Each connection's latest invoice carries its whole balance, so the amount
 * owed is that invoice's total_due − amount_paid. To age it, payments are taken
 * to clear the oldest bills first: what is still owed is made of the most
 * recent bills' charges. Walking back from the latest bill, each bill's
 * current_charges is counted until the balance is covered, and each part ages
 * from its own due date:
 *   not due | 1–30 | 31–60 | 61–90 | 90+ days overdue
 *
 * Carried as debt: the part of the balance from older bills (moved into the
 * latest invoice as balance brought forward), with those older invoices.
 */
class DebtReportController extends Controller
{
    public const BUCKETS = ['not_due', 'd1_30', 'd31_60', 'd61_90', 'd90_plus'];

    public function index(Request $request)
    {
        $validated = $this->validated($request) + $request->validate([
            'per_page'  => 'integer|min:1|max:200',
            'page'      => 'integer|min:1',
            'sort'      => 'nullable|in:amount,days,months,location',
        ]);

        $rows = $this->filtered($this->rows(), $validated);
        $perPage = (int) ($validated['per_page'] ?? 20);
        $page = (int) ($validated['page'] ?? 1);

        return response()->json([
            'summary' => $this->summary($rows),
            'by_zone' => $this->byZone($rows),
            'data'    => $rows->forPage($page, $perPage)->values(),
            'meta'    => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $rows->count(),
                'last_page'    => max(1, (int) ceil($rows->count() / $perPage)),
            ],
        ], 200);
    }

    public function export(Request $request)
    {
        try {
            $validated = $this->validated($request) + $request->validate(['sort' => 'nullable|in:amount,days,months,location']);
            $rows = $this->filtered($this->rows(), $validated);
            $summary = $this->summary($rows);
            $money = '#,##0';

            $info = [
                ['label' => 'Report', 'value' => 'Outstanding Debt Report'],
                ['label' => 'As of', 'value' => now()->toDateString()],
                ['label' => 'Filters', 'value' => $this->filterLabel($validated) ?: 'None'],
                ['label' => 'Exported At', 'value' => now()->format('Y-m-d H:i:s')],
            ];

            $bucketCols = [
                ['key' => 'not_due', 'label' => 'Not due', 'format' => $money],
                ['key' => 'd1_30', 'label' => '1-30 days', 'format' => $money],
                ['key' => 'd31_60', 'label' => '31-60 days', 'format' => $money],
                ['key' => 'd61_90', 'label' => '61-90 days', 'format' => $money],
                ['key' => 'd90_plus', 'label' => '90+ days', 'format' => $money],
            ];
            $bucketTotals = collect(self::BUCKETS)->mapWithKeys(fn ($b) => [$b => $summary['buckets'][$b]])->all();

            $details = $rows->map(fn ($r) => array_merge($r, $r['buckets'], [
                'carried_from' => collect($r['carried_from'])->pluck('invoice_number')->join(', '),
            ]))->all();

            $sheets = [
                [
                    'title' => 'Summary',
                    'info' => $info,
                    'columns' => [['key' => 'label', 'label' => 'Item'], ['key' => 'value', 'label' => 'Value', 'format' => $money]],
                    'data' => array_merge([
                        ['label' => 'Total outstanding (riel)', 'value' => $summary['total']],
                        ['label' => 'Connections owing', 'value' => $summary['connections']],
                        ['label' => 'Customers owing', 'value' => $summary['customers']],
                        ['label' => 'Overdue (riel)', 'value' => $summary['overdue']],
                        ['label' => 'Carried as debt from older invoices (riel)', 'value' => $summary['carried']],
                        ['label' => 'Average debt per connection (riel)', 'value' => $summary['average']],
                    ], array_map(fn ($c) => ['label' => "{$c['label']} (riel)", 'value' => $summary['buckets'][$c['key']]], $bucketCols)),
                ],
                [
                    'title' => 'By Zone',
                    'info' => $info,
                    'columns' => array_merge([
                        ['key' => 'zone', 'label' => 'Zone'],
                        ['key' => 'connections', 'label' => 'Connections'],
                        ['key' => 'amount', 'label' => 'Outstanding (riel)', 'format' => $money],
                    ], $bucketCols),
                    'data' => $this->byZone($rows)->map(fn ($z) => array_merge($z, $z['buckets']))->all(),
                    'totals' => ['zone' => 'Total', 'connections' => $summary['connections'], 'amount' => $summary['total']] + $bucketTotals,
                ],
                [
                    'title' => 'Details',
                    'info' => $info,
                    'columns' => array_merge([
                        ['key' => 'location_code', 'label' => 'Location'],
                        ['key' => 'zone', 'label' => 'Zone'],
                        ['key' => 'customer_code', 'label' => 'Customer ID'],
                        ['key' => 'customer', 'label' => 'Customer'],
                        ['key' => 'phone', 'label' => 'Phone'],
                        ['key' => 'customer_type', 'label' => 'Type'],
                        ['key' => 'invoice_number', 'label' => 'Latest Invoice'],
                        ['key' => 'months', 'label' => 'Months Unpaid'],
                        ['key' => 'oldest_due_date', 'label' => 'Oldest Due Date'],
                        ['key' => 'days_overdue', 'label' => 'Days Overdue'],
                        ['key' => 'last_payment_date', 'label' => 'Last Payment'],
                        ['key' => 'current_amount', 'label' => 'This Bill (riel)', 'format' => $money],
                        ['key' => 'carried_amount', 'label' => 'Carried as Debt (riel)', 'format' => $money],
                        ['key' => 'carried_from', 'label' => 'Carried From'],
                        ['key' => 'amount', 'label' => 'Outstanding (riel)', 'format' => $money],
                    ], $bucketCols),
                    'data' => $details,
                    'totals' => ['location_code' => 'Total', 'current_amount' => $summary['total'] - $summary['carried'], 'carried_amount' => $summary['carried'], 'amount' => $summary['total']] + $bucketTotals,
                ],
            ];

            return response()->json([
                'data'     => ExcelExportHelper::sheetsToBase64($sheets),
                'filename' => 'debt-report-' . now()->format('Ymd-His') . '.xlsx',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => 'Failed to export the report'], 500);
        }
    }

    //:::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: FILTERS

    private function validated(Request $request): array
    {
        return $request->validate([
            'keyword'       => 'nullable|string|max:255',
            'customer_type' => ['nullable', Rule::in(Lookup::codes('customer_type'))],
            'min_amount'    => 'nullable|integer|min:0',
            'min_days'      => 'nullable|integer|min:0',
            'min_months'    => 'nullable|integer|min:0',
        ] + ZoneFilter::rules());
    }

    private function filtered(Collection $rows, array $f): Collection
    {
        // Zones picked (with sub-zones), else every zone of the branch picked.
        if (($zoneIds = ZoneFilter::ids($f)) !== null) {
            $rows = $rows->whereIn('zone_id', $zoneIds->all());
        }
        if (!empty($f['customer_type'])) {
            $rows = $rows->where('customer_type', $f['customer_type']);
        }
        if (!empty($f['min_amount'])) {
            $rows = $rows->where('amount', '>=', (int) $f['min_amount']);
        }
        if (!empty($f['min_days'])) {
            $rows = $rows->where('days_overdue', '>=', (int) $f['min_days']);
        }
        if (!empty($f['min_months'])) {
            $rows = $rows->where('months', '>=', (int) $f['min_months']);
        }
        if (!empty($f['keyword'])) {
            $k = mb_strtolower($f['keyword']);
            $rows = $rows->filter(fn ($r) => collect([$r['location_code'], $r['customer_code'], $r['customer'], $r['customer_en'], $r['phone'], $r['invoice_number']])
                ->filter()
                ->contains(fn ($v) => str_contains(mb_strtolower($v), $k)));
        }

        return (match ($f['sort'] ?? 'amount') {
            'days'     => $rows->sortByDesc('days_overdue'),
            'months'   => $rows->sortByDesc('months'),
            'location' => $rows->sortBy('location_code'),
            default    => $rows->sortByDesc('amount'),
        })->values();
    }

    private function filterLabel(array $f): string
    {
        $parts = ZoneFilter::labels($f);
        if (!empty($f['customer_type'])) {
            $parts[] = 'Type ' . $f['customer_type'];
        }
        if (!empty($f['min_amount'])) {
            $parts[] = "Owes ≥ {$f['min_amount']}";
        }
        if (!empty($f['min_days'])) {
            $parts[] = "Overdue ≥ {$f['min_days']} days";
        }
        if (!empty($f['min_months'])) {
            $parts[] = "Unpaid ≥ {$f['min_months']} months";
        }
        if (!empty($f['keyword'])) {
            $parts[] = "Search \"{$f['keyword']}\"";
        }

        return implode(', ', $parts);
    }

    //:::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: ROWS

    // One row per connection that owes money today.
    private function rows(): Collection
    {
        $today = now()->startOfDay();

        // Each connection's latest issued invoice (drafts and cancelled left out).
        $latestIds = Invoice::query()
            ->join('billing_periods', 'billing_periods.id', '=', 'invoices.billing_period_id')
            ->billed()
            ->selectRaw('distinct on (invoices.connection_id) invoices.id')
            ->orderBy('invoices.connection_id')
            ->orderByDesc('billing_periods.year')
            ->orderByDesc('billing_periods.month');

        $latest = Invoice::whereIn('id', $latestIds)
            ->whereColumn('amount_paid', '<', 'total_due')
            ->with([
                'customer:id,customer_code,full_name,full_name_en,phone,customer_type',
                'connection:id,zone_id,location_code',
                'connection.zone:id,code',
            ])
            ->get();

        if ($latest->isEmpty()) {
            return collect();
        }

        $connectionIds = $latest->pluck('connection_id')->all();

        // Bill history of those connections, newest first (for aging).
        $history = Invoice::query()
            ->join('billing_periods', 'billing_periods.id', '=', 'invoices.billing_period_id')
            ->whereIn('invoices.connection_id', $connectionIds)
            ->billed()
            ->orderByDesc('billing_periods.year')
            ->orderByDesc('billing_periods.month')
            ->get(['invoices.id', 'invoices.invoice_number', 'invoices.connection_id', 'invoices.current_charges', 'invoices.due_date', 'invoices.balance_brought_forward'])
            ->groupBy('connection_id');

        // Last completed payment per connection.
        $lastPayments = DB::table('payment_allocations as pa')
            ->join('payments as p', 'p.id', '=', 'pa.payment_id')
            ->join('invoices as i', 'i.id', '=', 'pa.invoice_id')
            ->whereIn('i.connection_id', $connectionIds)
            ->where('p.status', 'completed')
            ->groupBy('i.connection_id')
            ->selectRaw('i.connection_id, max(p.payment_date) as last_payment')
            ->pluck('last_payment', 'connection_id');

        return $latest->map(function (Invoice $invoice) use ($history, $lastPayments, $today) {
            $owed = $invoice->total_due - $invoice->amount_paid;

            //::::::::::::::::::::::::::::::::::: AGING
            $buckets = array_fill_keys(self::BUCKETS, 0);
            $left = $owed;
            $months = 0;
            $oldestDue = null;
            $current = 0;          // owed on the latest bill's own charges
            $carriedFrom = [];     // older invoices whose unpaid charges were carried
            foreach ($history[$invoice->connection_id] ?? [] as $bill) {
                if ($left <= 0) {
                    break;
                }
                $part = min($left, max(0, (int) $bill->current_charges));
                if ($part <= 0) {
                    continue;
                }
                $buckets[$this->bucket(Carbon::parse($bill->due_date), $today)] += $part;
                $left -= $part;
                if ($bill->id === $invoice->id) {
                    $current = $part;
                } else {
                    $carriedFrom[] = ['id' => $bill->id, 'invoice_number' => $bill->invoice_number, 'amount' => $part];
                }
                $months++;
                $oldestDue = $bill->due_date;
            }
            // Balance older than the bills on record (e.g. an opening balance).
            if ($left > 0) {
                $buckets['d90_plus'] += $left;
            }

            $oldest = $oldestDue ? Carbon::parse($oldestDue) : null;

            return [
                'connection_id'     => $invoice->connection_id,
                'location_code'     => $invoice->location_code,
                'zone_id'           => $invoice->connection?->zone_id,
                'zone'              => $invoice->connection?->zone?->code,
                'customer_id'       => $invoice->customer_id,
                'customer_code'     => $invoice->customer?->customer_code,
                'customer'          => $invoice->customer?->full_name,
                'customer_en'       => $invoice->customer?->full_name_en,
                'phone'             => $invoice->customer?->phone,
                'customer_type'     => $invoice->customer?->customer_type,
                'invoice_id'        => $invoice->id,
                'invoice_number'    => $invoice->invoice_number,
                'months'            => $months,
                'oldest_due_date'   => $oldest?->toDateString(),
                'days_overdue'      => $oldest && $oldest->lt($today) ? (int) $oldest->diffInDays($today) : 0,
                'last_payment_date' => isset($lastPayments[$invoice->connection_id])
                    ? Carbon::parse($lastPayments[$invoice->connection_id])->toDateString()
                    : null,
                'amount'            => $owed,
                'current_amount'    => $current,
                'carried_amount'    => $owed - $current,
                'carried_from'      => $carriedFrom,
                'buckets'           => $buckets,
            ];
        });
    }

    private function bucket(Carbon $due, Carbon $today): string
    {
        if ($due->gte($today)) {
            return 'not_due';
        }
        $days = (int) $due->diffInDays($today);

        return match (true) {
            $days <= 30 => 'd1_30',
            $days <= 60 => 'd31_60',
            $days <= 90 => 'd61_90',
            default     => 'd90_plus',
        };
    }

    //:::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: TOTALS

    private function summary(Collection $rows): array
    {
        $buckets = collect(self::BUCKETS)->mapWithKeys(fn ($b) => [$b => (int) $rows->sum(fn ($r) => $r['buckets'][$b])])->all();
        $total = (int) $rows->sum('amount');

        return [
            'total'       => $total,
            'connections' => $rows->count(),
            'customers'   => $rows->pluck('customer_id')->unique()->count(),
            'overdue'     => $total - $buckets['not_due'],
            'carried'     => (int) $rows->sum('carried_amount'),
            'carried_connections' => $rows->where('carried_amount', '>', 0)->count(),
            'average'     => $rows->count() ? (int) round($total / $rows->count()) : 0,
            'buckets'     => $buckets,
        ];
    }

    private function byZone(Collection $rows): Collection
    {
        return $rows->groupBy('zone')
            ->map(fn ($group, $zone) => [
                'zone'        => $zone ?: '-',
                'connections' => $group->count(),
                'amount'      => (int) $group->sum('amount'),
                'buckets'     => collect(self::BUCKETS)->mapWithKeys(fn ($b) => [$b => (int) $group->sum(fn ($r) => $r['buckets'][$b])])->all(),
            ])
            ->sortBy('zone')
            ->values();
    }
}
