<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\BillingPeriod;
use App\Models\Billing\Invoice;
use App\Models\Master\CompanySetting;
use App\Models\Master\PaymentChannel;
use App\Services\InvoiceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    // Most invoices printed in one go (one A4 page each).
    private const PRINT_LIMIT = 1000;

    // Most invoices saved as PDF files in one go (mobile / web download):
    // drawn one by one on the device, so a whole period fits.
    private const DOWNLOAD_LIMIT = 5000;

    // Optional paging of the print / download batch (a list to pick from):
    // per_page given → one page, with meta; else every invoice at once.
    private const PAGE_RULES = [
        'page'     => 'nullable|integer|min:1',
        'per_page' => 'nullable|integer|min:1|max:200',
        'keyword'  => 'nullable|string|max:100',
    ];

    public const STATUSES = ['draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled'];

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'billing_period_id' => 'nullable|integer|exists:billing_periods,id',
            'customer_id'       => 'nullable|integer|exists:customers,id',
            'status'            => ['nullable', Rule::in([...self::STATUSES, 'carried'])],
            // "customer": one row per customer and period (invoices[] inside).
            'group'             => 'nullable|in:customer',
        ] + \App\Support\ZoneFilter::rules());

        Invoice::markOverdue();

        if (($validated['group'] ?? null) === 'customer') {
            return $this->groupedList($validated);
        }

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Invoice::query()->withCarriedTo()->with([
            'customer:id,customer_code,full_name,phone',
            'billingPeriod:id,year,month,is_closed',
            'carriedTo:id,uuid,invoice_number',
        ]);
        $this->filter($query, $validated);

        $query->orderBy('invoices.id', $validated['sort_direction'] ?? 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // The list's filters: keyword, zones, status, period, customer.
    private function filter($query, array $validated, bool $withKeyword = true): void
    {
        if ($withKeyword && !empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('invoice_number', 'ilike', "%{$keyword}%")
                    ->orWhere('location_code', 'ilike', "%{$keyword}%")
                    ->orWhere('meter_number', 'ilike', "%{$keyword}%")
                    ->orWhereHas('customer', fn ($q) => $q->where('full_name', 'ilike', "%{$keyword}%")
                        ->orWhere('customer_code', 'ilike', "%{$keyword}%"));
            });
        }

        if ($zoneIds = \App\Support\ZoneFilter::ids($validated)) {
            $query->whereHas('connection', fn ($q) => $q->whereIn('zone_id', $zoneIds));
        }

        // "carried": unpaid balance moved into a newer invoice (owed there, not here).
        // "overdue" also matches part-paid invoices already past their due date.
        // Unpaid statuses leave out the carried ones.
        $status = $validated['status'] ?? null;
        if ($status === 'carried') {
            $query->carried();
        } elseif ($status === 'overdue') {
            $query->carried(false)->where(function ($q) {
                $q->where('status', 'overdue')
                    ->orWhere(fn ($q) => $q->whereIn('status', ['issued', 'partially_paid'])->where('due_date', '<', now()->toDateString()));
            });
        } elseif ($status) {
            $query->where('status', $status);
            if (in_array($status, ['issued', 'partially_paid'], true)) {
                $query->carried(false);
            }
        }

        foreach (['billing_period_id', 'customer_id'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }
    }

    /**
     * The list with one row per customer and period: each row has that
     * customer's invoices of the period (one per connection) and their sums.
     * A row shows when any of its invoices matches; its other invoices show
     * too when they match the filters other than the keyword. meta.invoices
     * counts the invoices matching, meta.total the rows.
     */
    private function groupedList(array $validated)
    {
        $matching = Invoice::query();
        $this->filter($matching, $validated);

        $invoiceCount = (clone $matching)->count();
        $page = $matching
            ->selectRaw('invoices.customer_id, invoices.billing_period_id, max(invoices.id) as last_id')
            ->groupBy('invoices.customer_id', 'invoices.billing_period_id')
            ->orderBy('last_id', $validated['sort_direction'] ?? 'desc')
            ->paginate($validated['per_page'] ?? 10);
        $groups = collect($page->items())->map(fn ($g) => [(int) $g->customer_id, (int) $g->billing_period_id]);

        $invoices = collect();
        if ($groups->isNotEmpty()) {
            $query = Invoice::query()->withCarriedTo()->with([
                'customer:id,customer_code,full_name,phone',
                'billingPeriod:id,year,month,is_closed',
                'carriedTo:id,uuid,invoice_number',
            ]);
            $this->filter($query, $validated, false);
            $pairs = $groups->map(fn () => '(?, ?)')->join(', ');
            $invoices = $query
                ->whereRaw("(invoices.customer_id, invoices.billing_period_id) in ({$pairs})", $groups->flatten()->all())
                ->orderBy('invoices.location_code')
                ->orderBy('invoices.id')
                ->get()
                ->groupBy(fn (Invoice $i) => $i->customer_id . '-' . $i->billing_period_id);
        }

        $rows = $groups->map(function ($g) use ($invoices) {
            $list = $invoices->get("{$g[0]}-{$g[1]}", collect())->values();
            $first = $list->first();

            return [
                'id'             => "{$g[0]}-{$g[1]}",
                'customer_id'    => $g[0],
                'customer'       => $first?->customer,
                'billing_period' => $first?->billingPeriod,
                'invoices'       => $list,
                'totals'         => [
                    'consumption'     => $list->sum('consumption'),
                    'current_charges' => $list->sum('current_charges'),
                    'total_due'       => $list->sum('total_due'),
                    'amount_paid'     => $list->sum('amount_paid'),
                ],
            ];
        });

        return response()->json([
            'data' => $rows->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
                'last_page'    => $page->lastPage(),
                'invoices'     => $invoiceCount,
                'grouped'      => true,
            ],
        ], 200);
    }

    // A customer's invoices still to pay: only each connection's latest
    // invoice, since it already carries the older balances (?customer_id=).
    public function outstanding(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
        ]);

        $latestIds = Invoice::where('invoices.customer_id', $validated['customer_id'])
            ->billed()
            ->join('billing_periods', 'billing_periods.id', '=', 'invoices.billing_period_id')
            ->orderByDesc('billing_periods.year')
            ->orderByDesc('billing_periods.month')
            ->get(['invoices.id', 'invoices.connection_id'])
            ->unique('connection_id')
            ->pluck('id');

        $invoices = Invoice::whereIn('id', $latestIds)
            ->whereColumn('amount_paid', '<', 'total_due')
            ->with('billingPeriod:id,year,month')
            ->orderBy('due_date')
            ->get(['id', 'invoice_number', 'billing_period_id', 'location_code', 'due_date', 'total_due', 'amount_paid', 'status'])
            ->map(fn (Invoice $i) => $i->toArray() + ['remaining' => $i->remaining]);

        return response()->json(['data' => $invoices], 200);
    }

    // Everything needed to show / print the invoice.
    public function show(Invoice $invoice)
    {
        Invoice::markOverdue();
        $invoice->refresh();
        $invoice->setAttribute('carried_to_id', Invoice::withCarriedTo()->find($invoice->id)?->carried_to_id);

        $invoice->load([
            'carriedTo:id,uuid,invoice_number',
            'branch',
            // Where it is (the detail's info line, not printed).
            'connection:id,location_code,zone_id',
            'connection.zone:id,code,name',
            'customer:id,customer_code,full_name,full_name_en,phone,village,commune,district,province,address_kh,house_no,street,village_id,commune_id',
            'billingPeriod:id,year,month,is_closed',
            'items',
            'allocations.payment:id,receipt_number,payment_date,payment_channel_id,status',
            'allocations.payment.paymentChannel:id,name',
        ]);

        $invoice->customer?->append('address_short');

        return response()->json([
            'data'      => $invoice,
            'company'   => CompanySetting::current(),
            'channels'  => PaymentChannel::where('is_active', true)->where('show_on_invoice', true)
                ->orderBy('sort_order')->get(['id', 'code', 'name', 'logo_path']),
        ], 200);
    }

    // Every invoice of one billing period — optionally one branch / some
    // zones (with their sub-zones) and only those still owed — in route order (zone, then
    // location), with what the paper invoice needs, to print them all at once.
    public function printBatch(Request $request)
    {
        $validated = $request->validate([
            'billing_period_id' => 'required|integer|exists:billing_periods,id',
            'unpaid_only'       => 'nullable|boolean',
            'embed_images'      => 'nullable|boolean',
        ] + self::PAGE_RULES + \App\Support\ZoneFilter::rules());

        $embed = $request->boolean('embed_images');

        return $this->batch($validated, $request->boolean('unpaid_only'), $embed, $embed ? self::DOWNLOAD_LIMIT : self::PRINT_LIMIT);
    }

    // The same batch for meter readers (mobile app), to save every invoice
    // of a period and print them on paper: only once the period is closed
    // (its invoices are final).
    public function printClosed(Request $request)
    {
        $validated = $request->validate([
            'billing_period_id' => 'required|integer',
            'embed_images'      => 'nullable|boolean',
        ] + self::PAGE_RULES + \App\Support\ZoneFilter::rules());

        // Scoped to the working branch (X-Branch-Id): the app switches to
        // the period's branch first, so customers and zones match too.
        $period = BillingPeriod::query()->find($validated['billing_period_id']);
        if (! $period) {
            throw ValidationException::withMessages(['billing_period_id' => 'This billing period was not found.']);
        }
        if (! $period->is_closed) {
            throw ValidationException::withMessages(['billing_period_id' => 'Invoices can be downloaded once the billing period is closed.']);
        }

        return $this->batch($validated, false, $request->boolean('embed_images'), self::DOWNLOAD_LIMIT);
    }

    // Every billed invoice of one period (optionally some zones and only
    // those still owed), in route order, with what the paper invoice needs.
    // Each invoice has its walk_no (place in the walking order of the whole
    // batch): the same on every page, in a search, and in file names.
    // per_page → one page (keyword searches number, location, customer),
    // with meta and the batch's summary; otherwise all of them at once.
    private function batch(array $validated, bool $unpaidOnly, bool $embedImages = false, int $limit = self::PRINT_LIMIT)
    {
        $zoneIds = \App\Support\ZoneFilter::ids($validated);

        $query = Invoice::query()
            ->where('billing_period_id', $validated['billing_period_id'])
            ->billed()
            ->when($zoneIds, fn ($q) => $q->whereHas('connection', fn ($q) => $q->whereIn('zone_id', $zoneIds)))
            ->when($unpaidOnly, fn ($q) => $q->whereColumn('amount_paid', '<', 'total_due'));

        $paged = ! empty($validated['per_page']);
        $summary = (clone $query)->toBase()
            ->selectRaw('count(*) as count, count(distinct invoices.customer_id) as customers, coalesce(sum(invoices.total_due), 0) as total_due')
            ->first();
        $count = (int) $summary->count;
        if (! $paged && $count > $limit) {
            return response()->json([
                'error' => "Too many invoices at once ({$count}). Choose a branch or zones to get fewer than {$limit}.",
            ], 422);
        }

        // Walking order: by zone, then location; a customer's invoices (one
        // per connection) together, at the place of their first location.
        $keyed = (clone $query)->toBase()
            ->select('invoices.id', 'invoices.customer_id', 'invoices.zone_label', 'invoices.location_code', 'invoices.invoice_number')
            ->selectRaw("min(coalesce(invoices.zone_label, '') || '|' || coalesce(invoices.location_code, '')) over (partition by invoices.customer_id) as customer_key");
        $ordered = DB::query()->fromSub($keyed, 'k')
            ->select('k.id', 'k.customer_id', 'k.location_code', 'k.invoice_number')
            ->selectRaw('row_number() over (order by k.customer_key, k.customer_id, k.zone_label, k.location_code, k.id) as walk_no');
        $rows = DB::query()->fromSub($ordered, 'o')->select('o.id', 'o.walk_no')->orderBy('o.walk_no');

        $keyword = trim($validated['keyword'] ?? '');
        if ($keyword !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $keyword) . '%';
            $rows->leftJoin('customers as c', 'c.id', '=', 'o.customer_id')
                ->where(fn ($q) => $q->where('o.invoice_number', 'ilike', $like)
                    ->orWhere('o.location_code', 'ilike', $like)
                    ->orWhere('c.customer_code', 'ilike', $like)
                    ->orWhere('c.full_name', 'ilike', $like));
        }

        $meta = null;
        if ($paged) {
            $page = $rows->paginate((int) $validated['per_page'], ['o.id', 'o.walk_no'], 'page', (int) ($validated['page'] ?? 1));
            $walk = collect($page->items())->pluck('walk_no', 'id');
            $meta = [
                'current_page' => $page->currentPage(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
                'last_page'    => $page->lastPage(),
            ];
        } else {
            $walk = $rows->get()->pluck('walk_no', 'id');
        }

        $invoices = Invoice::query()
            ->whereKey($walk->keys()->all())
            ->with([
                'branch',
                'customer:id,customer_code,full_name,village,commune,house_no,street,village_id,commune_id',
                'billingPeriod:id,year,month',
                'items',
            ])
            ->get()
            ->each(function ($i) use ($walk) {
                $i->setAttribute('walk_no', (int) $walk[$i->id]);
                $i->customer?->append('address_short');
            })
            ->sortBy('walk_no')
            ->values();

        $company = CompanySetting::current();
        $channels = PaymentChannel::where('is_active', true)->where('show_on_invoice', true)
            ->orderBy('sort_order')->get(['id', 'code', 'name', 'logo_path']);

        return response()->json([
            'data'     => $invoices,
            'company'  => $company,
            'channels' => $channels,
            // The whole batch (not only this page).
            'summary'  => [
                'count'     => $count,
                'customers' => (int) $summary->customers,
                'total_due' => (int) $summary->total_due,
            ],
            'meta'     => $meta,
            // embed_images=1: the logos as data URLs (storage path → data URL),
            // for pages drawn to PDF in the browser (a canvas can't use images
            // from another origin without CORS).
            'images'   => $embedImages
                ? $this->embeddedImages(collect([$company?->logo_path])
                    ->merge($invoices->pluck('branch.logo_path'))
                    ->merge($channels->pluck('logo_path')))
                : (object) [],
        ], 200);
    }

    // Each distinct public-disk image as a data URL (missing ones left out).
    private function embeddedImages(\Illuminate\Support\Collection $paths): array
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $out = [];
        foreach ($paths->filter()->unique() as $path) {
            if (! is_string($path) || str_contains($path, '..') || ! $disk->exists($path)) {
                continue;
            }
            $mime = $disk->mimeType($path) ?: 'application/octet-stream';
            if (! str_starts_with($mime, 'image/') || $disk->size($path) > 2 * 1024 * 1024) {
                continue;
            }
            $out[$path] = 'data:' . $mime . ';base64,' . base64_encode($disk->get($path));
        }

        return $out;
    }

    // Invoices for every reading of the period not invoiced yet (optionally one zone).
    public function generate(Request $request, InvoiceGenerator $generator)
    {
        return $this->attempt(function () use ($request, $generator) {
            $validated = $request->validate([
                'billing_period_id' => 'required|integer|exists:billing_periods,id',
            ] + \App\Support\ZoneFilter::rules());

            $period = BillingPeriod::findOrFail($validated['billing_period_id']);
            if ($period->is_closed) {
                throw ValidationException::withMessages(['billing_period_id' => 'This billing period is closed.']);
            }

            $result = $generator->generate($period, \App\Support\ZoneFilter::ids($validated, true));

            return response()->json([
                'message'   => "{$result['issued']} draft(s) issued, {$result['created']} invoice(s) generated",
                'data'      => $result,
            ], 200);
        }, 'Failed to generate invoices');
    }

    /**
     * The accountant issues draft invoices: the ones picked (ids), or every
     * draft of a period / of all open periods (optionally one zone). Issued invoices become money:
     * payable, in balances and reports, and their reading is locked.
     */
    public function issue(Request $request, InvoiceGenerator $generator)
    {
        return $this->attempt(function () use ($request, $generator) {
            $validated = $request->validate([
                // Neither ids nor period: every draft of the open periods.
                'ids'               => 'nullable|array|max:2000',
                'ids.*'             => 'integer',
                'billing_period_id' => 'nullable|integer|exists:billing_periods,id',
            ] + \App\Support\ZoneFilter::rules());

            $zoneIds = \App\Support\ZoneFilter::ids($validated);

            $drafts = Invoice::query()
                ->where('status', 'draft')
                ->whereHas('billingPeriod', fn ($q) => $q->where('is_closed', false))
                ->when(!empty($validated['ids']), fn ($q) => $q->whereIn('id', $validated['ids']))
                ->when(!empty($validated['billing_period_id']), fn ($q) => $q->where('billing_period_id', $validated['billing_period_id']))
                ->when($zoneIds, fn ($q) => $q->whereHas('connection', fn ($c) => $c->whereIn('zone_id', $zoneIds)))
                ->orderBy('id')
                ->get();

            $issued = DB::transaction(fn () => $generator->issue($drafts));

            return response()->json(['message' => "{$issued} invoice(s) issued", 'issued' => $issued], 200);
        }, 'Failed to issue invoices');
    }

    /**
     * Issued invoices back to draft (undo "issue"), so the reading can be
     * fixed and the invoice re-priced. Only when nothing depends on it yet:
     *   - no payment on it (paid / part-paid ones are skipped),
     *   - its billing period still open,
     *   - no later invoice of the connection (that one carries its balance).
     * ids: those invoices; otherwise every issued one of the period (and zone).
     * Returns how many went back and why the others were skipped.
     */
    public function unissue(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $request->validate([
                'ids'               => 'nullable|array|max:2000',
                'ids.*'             => 'integer',
                'billing_period_id' => 'required_without:ids|nullable|integer|exists:billing_periods,id',
            ] + \App\Support\ZoneFilter::rules());

            $zoneIds = \App\Support\ZoneFilter::ids($validated);

            $invoices = Invoice::query()
                ->with('billingPeriod:id,year,month,is_closed')
                ->whereIn('status', ['issued', 'overdue', 'partially_paid', 'paid'])
                ->when(!empty($validated['ids']), fn ($q) => $q->whereIn('id', $validated['ids']))
                ->when(empty($validated['ids']), fn ($q) => $q->where('billing_period_id', $validated['billing_period_id']))
                ->when($zoneIds, fn ($q) => $q->whereHas('connection', fn ($c) => $c->whereIn('zone_id', $zoneIds)))
                ->orderBy('id')
                ->get();

            $skipped = ['paid' => 0, 'closed' => 0, 'later' => 0];
            $reverted = 0;
            DB::transaction(function () use ($invoices, &$skipped, &$reverted) {
                foreach ($invoices as $invoice) {
                    if ($invoice->billingPeriod?->is_closed) {
                        $skipped['closed']++;
                        continue;
                    }
                    if ($invoice->amount_paid > 0 || $invoice->allocations()->whereHas('payment', fn ($q) => $q->where('status', 'completed'))->exists()) {
                        $skipped['paid']++;
                        continue;
                    }
                    if ($this->hasLaterInvoice($invoice)) {
                        $skipped['later']++;
                        continue;
                    }
                    $invoice->status = 'draft';
                    $invoice->save();
                    $reverted++;
                }
            });

            if (!empty($validated['ids']) && count($validated['ids']) === 1 && !$reverted) {
                $reason = match (true) {
                    $skipped['paid'] > 0   => 'This invoice has payments. Reverse them first.',
                    $skipped['closed'] > 0 => 'This billing period is closed.',
                    $skipped['later'] > 0  => 'A later invoice already carries this balance. Move that one back to draft or delete it first.',
                    default                => 'Only an issued invoice can go back to draft.',
                };
                throw ValidationException::withMessages(['invoice' => $reason]);
            }

            return response()->json([
                'message'  => "{$reverted} invoice(s) back to draft",
                'reverted' => $reverted,
                'skipped'  => $skipped,
            ], 200);
        }, 'Failed to move invoices back to draft');
    }

    // Another (not cancelled) invoice of the same connection in a later period.
    private function hasLaterInvoice(Invoice $invoice): bool
    {
        $period = $invoice->billingPeriod;

        return Invoice::where('connection_id', $invoice->connection_id)
            ->where('id', '!=', $invoice->id)
            ->where('status', '!=', 'cancelled')
            ->whereHas('billingPeriod', function ($q) use ($period) {
                $q->where('year', '>', $period->year)
                    ->orWhere(fn ($q) => $q->where('year', $period->year)->where('month', '>', $period->month));
            })
            ->exists();
    }

    // Only an unpaid invoice of an open period, and only the connection's
    // latest one (a later invoice already carries its balance).
    public function destroy(Invoice $invoice)
    {
        return $this->attempt(function () use ($invoice) {
            if ($invoice->billingPeriod?->is_closed) {
                throw ValidationException::withMessages(['invoice' => 'This billing period is closed.']);
            }

            if ($invoice->allocations()->exists()) {
                throw ValidationException::withMessages(['invoice' => 'This invoice has payments. Reverse them first.']);
            }

            $hasLater = Invoice::where('connection_id', $invoice->connection_id)
                ->where('id', '!=', $invoice->id)
                ->whereHas('billingPeriod', function ($q) use ($invoice) {
                    $period = $invoice->billingPeriod;
                    $q->where('year', '>', $period->year)
                        ->orWhere(fn ($q) => $q->where('year', $period->year)->where('month', '>', $period->month));
                })
                ->exists();

            if ($hasLater) {
                throw ValidationException::withMessages(['invoice' => 'A later invoice already carries this balance. Delete that one first.']);
            }

            DB::transaction(fn () => $invoice->delete());

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }
}
