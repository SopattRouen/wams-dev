<?php

namespace App\Services;

use App\Models\Billing\BillingPeriod;
use App\Models\Billing\Invoice;
use App\Models\Billing\MeterReading;
use App\Models\Master\CompanySetting;
use App\Models\Master\Tariff;
use Illuminate\Support\Facades\DB;

/**
 * Turns meter readings into invoices.
 *
 * Flow: saving a reading makes a DRAFT invoice for it (draftFor). The
 * accountant reviews the drafts and issues them (issue / generate). A draft
 * follows its reading: correcting the reading recalculates the draft (same
 * number). Drafts are not money yet: they are left out of balances, debt,
 * payments and reports (Invoice::billed()).
 *
 * Charges: one water_usage line per tariff block the consumption reaches,
 * plus the tariff's monthly meter rent (ថែទាំនាឡិកា).
 *
 * Balance: each invoice carries the connection's whole outstanding balance,
 * as printed on the paper invoice:
 *   balance_brought_forward = previous invoice's total_due
 *   payment_received        = what was paid on that previous invoice
 *   balance_at_billing_date = balance_brought_forward − payment_received
 *   total_balance/total_due = balance_at_billing_date + current_charges
 * So a customer always pays the latest invoice; older ones are settled by it.
 */
class InvoiceGenerator
{
    private const WITH = [
        'meter.connection.zone.parent',
        'meter.connection.zone.branch',
        'meter.connection.tariff.blocks',
        'meter.connection.customer:id,customer_type',
        'billingPeriod',
    ];

    /**
     * Issue a period's invoices (the "Generate invoices" action): its drafts
     * become issued, and readings that have no invoice yet get an issued one.
     * Returns ['created' => n, 'issued' => n, 'skipped' => [reason => n]].
     */
    public function generate(BillingPeriod $period, ?\Illuminate\Support\Collection $zoneIds = null): array
    {
        $zoneFilter = fn ($q) => $q->whereHas('meter.connection', fn ($q) => $q->whereIn('zone_id', $zoneIds));

        $drafts = Invoice::query()
            ->where('billing_period_id', $period->id)
            ->where('status', 'draft')
            ->when($zoneIds, fn ($q) => $q->whereHas('connection', fn ($q) => $q->whereIn('zone_id', $zoneIds)))
            ->get();
        $issued = $this->issue($drafts);

        $created = 0;
        $skipped = [];
        $readings = MeterReading::query()
            ->where('billing_period_id', $period->id)
            ->whereDoesntHave('invoice', fn ($q) => $q->withoutGlobalScope('branch'))
            ->with(self::WITH)
            ->when($zoneIds, $zoneFilter)
            ->orderBy('id')
            ->get();

        foreach ($readings as $reading) {
            $result = $this->build($reading, 'issued');
            if ($result instanceof Invoice) {
                $created++;
            } else {
                $skipped[$result] = ($skipped[$result] ?? 0) + 1;
            }
        }

        return ['created' => $created, 'issued' => $issued, 'skipped' => $skipped];
    }

    /**
     * The draft invoice of a reading, made or recalculated after the reading
     * is saved. Returns the draft, or a skip reason (string) when there is
     * none: already issued (the reading is then locked anyway), no tariff…
     */
    public function draftFor(MeterReading $reading): Invoice|string
    {
        $reading->loadMissing(self::WITH);
        $existing = Invoice::withoutGlobalScope('branch')->where('meter_reading_id', $reading->id)
            ->where('status', '!=', 'cancelled')->first();

        if ($existing && $existing->status !== 'draft') {
            return 'already_invoiced';
        }
        if ($reading->billingPeriod?->is_closed) {
            return 'period_closed';
        }

        $result = $this->build($reading, 'draft', $existing);

        // Can't be priced any more (e.g. no matching tariff): drop the stale draft.
        if (!$result instanceof Invoice && $existing) {
            $this->deleteDraft($existing);
        }

        return $result;
    }

    // Draft → issued (or overdue when its due date has passed). Returns how many.
    public function issue(iterable $invoices): int
    {
        $count = 0;
        foreach ($invoices as $invoice) {
            if ($invoice->status !== 'draft') {
                continue;
            }
            $invoice->status = 'issued';
            $invoice->refreshPaymentStatus();
            $count++;
        }

        return $count;
    }

    public function deleteDraft(Invoice $invoice): void
    {
        if ($invoice->status !== 'draft') {
            return;
        }
        DB::transaction(function () use ($invoice) {
            $invoice->items()->delete();
            $invoice->delete();
        });
    }

    /**
     * Price a reading into an invoice with the given status: a new one, or
     * `$existing` (a draft) refilled with fresh figures and lines, keeping its
     * number. Returns the invoice, or a skip reason.
     */
    private function build(MeterReading $reading, string $status, ?Invoice $existing = null): Invoice|string
    {
        $reading->loadMissing(self::WITH);
        $period = $reading->billingPeriod;
        $connection = $reading->meter?->connection;
        if (!$connection || !$period) {
            return 'no_connection';
        }

        // The connection already has another invoice this period (e.g. its meter was replaced).
        $other = Invoice::withoutGlobalScope('branch')
            ->where('connection_id', $connection->id)
            ->where('billing_period_id', $period->id)
            ->where('status', '!=', 'cancelled')
            ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
            ->exists();
        if ($other) {
            return 'already_invoiced';
        }

        // The connection's override, else the tariff matching its customer type,
        // branch, zone and meter size on the period's last day.
        $tariff = Tariff::resolveFor($connection, $reading->meter, $period->period_to ?? $period->invoice_date ?? now());
        if (!$tariff || $tariff->blocks->isEmpty()) {
            return 'no_tariff';
        }

        $setting = CompanySetting::current();

        return DB::transaction(function () use ($reading, $connection, $tariff, $period, $setting, $status, $existing) {
            //:::::::::::::::::::::::::::::::::::: CHARGES
            $items = [];
            foreach ($tariff->priceBlocks($reading->consumption) as $line) {
                $items[] = $line + ['item_type' => 'water_usage', 'description' => null];
            }
            if ($tariff->meter_rent > 0) {
                $items[] = [
                    'item_type'   => 'meter_rent',
                    'description' => 'ថែទាំនាឡិកា',
                    'from_m3'     => null,
                    'to_m3'       => null,
                    'quantity'    => 1,
                    'rate'        => $tariff->meter_rent,
                    'amount'      => $tariff->meter_rent,
                ];
            }
            $currentCharges = array_sum(array_column($items, 'amount'));

            //:::::::::::::::::::::::::::::::::::: BALANCE CARRIED FORWARD
            $previous = $this->previousInvoice($connection->id, $period);
            $broughtForward = $previous?->total_due ?? 0;
            $paymentReceived = $previous?->amount_paid ?? 0;
            $balanceAtBilling = $broughtForward - $paymentReceived;
            $total = $balanceAtBilling + $currentCharges;

            //:::::::::::::::::::::::::::::::::::: INVOICE
            $attributes = [
                'branch_id'                 => $connection->zone?->branch_id,
                'customer_id'               => $connection->customer_id,
                'connection_id'             => $connection->id,
                'meter_id'                  => $reading->meter_id,
                'billing_period_id'         => $period->id,
                'meter_reading_id'          => $reading->id,
                'invoice_date'              => $period->invoice_date,
                'payment_start_date'        => $period->payment_start_date,
                'period_from'               => $period->period_from,
                'period_to'                 => $period->period_to,
                // A branch with its own days to pay: invoice date + those days.
                'due_date'                  => $connection->zone?->branch?->due_days !== null && $period->invoice_date
                    ? $period->invoice_date->copy()->addDays($connection->zone->branch->due_days)->toDateString()
                    : $period->due_date,
                'zone_label'                => $connection->zone?->label,
                'location_code'             => $connection->location_code,
                'meter_number'              => $reading->meter->meter_number,
                'meter_size'                => $reading->meter->meter_size,
                'previous_reading'          => $reading->previous_reading,
                'current_reading'           => $reading->current_reading,
                'consumption'               => $reading->consumption,
                'last_payment_date'         => $previous?->paid_date,
                'balance_brought_forward'   => $broughtForward,
                'payment_received'          => $paymentReceived,
                'balance_at_billing_date'   => $balanceAtBilling,
                'current_charges'           => $currentCharges,
                'total_balance'             => $total,
                'total_due'                 => $total,
                'status'                    => $status,
            ];

            if ($existing) {
                $existing->fill($attributes)->save();
                $existing->items()->delete();
                $invoice = $existing;
            } else {
                // Each branch numbers its own invoices (its prefix).
                $attributes['invoice_number'] = $this->nextNumber($connection->zone?->branch?->invoice_prefix ?: ($setting->invoice_prefix ?: 'INV'), $period);
                $invoice = Invoice::create($attributes);
            }

            foreach ($items as $i => $item) {
                $invoice->items()->create($item + ['sort_order' => $i]);
            }

            return $invoice;
        });
    }

    // The connection's latest non-cancelled invoice before this period
    // (a draft counts: issuing in order keeps the balances right).
    public function previousInvoice(int $connectionId, BillingPeriod $period): ?Invoice
    {
        return Invoice::withoutGlobalScope('branch')
            ->join('billing_periods', 'billing_periods.id', '=', 'invoices.billing_period_id')
            ->where('invoices.connection_id', $connectionId)
            ->where('invoices.status', '!=', 'cancelled')
            ->where(function ($q) use ($period) {
                $q->where('billing_periods.year', '<', $period->year)
                    ->orWhere(function ($q) use ($period) {
                        $q->where('billing_periods.year', $period->year)
                            ->where('billing_periods.month', '<', $period->month);
                    });
            })
            ->orderByDesc('billing_periods.year')
            ->orderByDesc('billing_periods.month')
            ->select('invoices.*')
            ->first();
    }

    // INV2612-000357: prefix + invoice year/month (YYMM) + running number for that month.
    private function nextNumber(string $prefix, BillingPeriod $period): string
    {
        $base = $prefix . $period->invoice_date->format('ym') . '-';

        // Across all branches: the number must be unique everywhere.
        $last = Invoice::withoutGlobalScope('branch')->where('invoice_number', 'like', $base . '%')
            ->orderByDesc('invoice_number')
            ->lockForUpdate()
            ->value('invoice_number');

        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
