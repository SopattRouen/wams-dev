<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\Invoice;
use App\Models\Billing\Payment;
use App\Support\CurrentBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public const STATUSES = ['pending', 'completed', 'reversed'];

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'              => 'integer|min:1|max:100',
            'keyword'               => 'nullable|string|max:255',
            'sort_direction'        => 'in:asc,desc',
            'customer_id'           => 'nullable|integer|exists:customers,id',
            'payment_channel_id'    => 'nullable|integer|exists:payment_channels,id',
            'received_by'           => 'nullable|integer|exists:employees,id',
            'status'                => ['nullable', Rule::in(self::STATUSES)],
            'date_from'             => 'nullable|date',
            'date_to'               => 'nullable|date',
            // Payments of the invoices of one billing period.
            'billing_period_id'     => 'nullable|integer|exists:billing_periods,id',
        ] + \App\Support\ZoneFilter::rules());

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Payment::query()->with([
            'customer:id,customer_code,full_name',
            'paymentChannel:id,code,name',
            'receiver:id,full_name',
            'enteredByUser:id,name',
            'allocations:id,payment_id,invoice_id,amount',
            // Each invoice it pays: one per connection of the customer.
            'allocations.invoice:id,invoice_number,location_code,billing_period_id',
            'allocations.invoice.billingPeriod:id,year,month',
        ]);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('receipt_number', 'ilike', "%{$keyword}%")
                    ->orWhere('reference_number', 'ilike', "%{$keyword}%")
                    ->orWhereHas('customer', fn ($q) => $q->where('full_name', 'ilike', "%{$keyword}%")
                        ->orWhere('customer_code', 'ilike', "%{$keyword}%"))
                    ->orWhereHas('allocations.invoice', fn ($q) => $q->where('invoice_number', 'ilike', "%{$keyword}%"));
            });
        }

        foreach (['customer_id', 'payment_channel_id', 'received_by', 'status'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }

        if (!empty($validated['billing_period_id'])) {
            $query->whereHas('allocations.invoice', fn ($q) => $q->where('billing_period_id', $validated['billing_period_id']));
        }

        // Zones picked: payments of invoices in them. Only a branch: the
        // payment's own branch (also catches payments not on an invoice).
        if (!empty($validated['zone_ids']) || !empty($validated['zone_id'])) {
            $zoneIds = \App\Support\ZoneFilter::ids($validated);
            $query->whereHas('allocations.invoice.connection', fn ($q) => $q->whereIn('zone_id', $zoneIds));
        } elseif (!empty($validated['branch_id'])) {
            $query->where('payments.branch_id', $validated['branch_id']);
        }

        if (!empty($validated['date_from'])) {
            $query->whereDate('payment_date', '>=', $validated['date_from']);
        }
        if (!empty($validated['date_to'])) {
            $query->whereDate('payment_date', '<=', $validated['date_to']);
        }

        $query->orderBy('payment_date', $validated['sort_direction'] ?? 'desc')->orderBy('id', 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Everything needed to show / print the receipt.
    public function show(Payment $payment)
    {
        $payment->load([
            'branch',
            'customer:id,customer_code,full_name,full_name_en,phone,village,commune,district,province,address_kh,house_no,street,village_id,commune_id',
            'paymentChannel:id,code,name,logo_path',
            'receiver:id,employee_code,full_name',
            'enteredByUser:id,name',
            'allocations.invoice:id,invoice_number,billing_period_id,connection_id,location_code,meter_number,consumption,due_date,total_due,amount_paid,status',
            'allocations.invoice.billingPeriod:id,year,month',
            // The zone of each invoice paid (the detail's Zones field and column).
            'allocations.invoice.connection:id,zone_id',
            'allocations.invoice.connection.zone:id,code,name',
        ]);

        $payment->customer?->append('address_short');

        return response()->json([
            'data'    => $payment,
            'company' => \App\Models\Master\CompanySetting::current(),
        ], 200);
    }

    // Record a payment. With no allocations given, the amount is spread over
    // the customer's outstanding invoices, earliest due date first.
    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'customer_id'               => 'required|integer|exists:customers,id',
                'payment_channel_id'        => 'required|integer|exists:payment_channels,id',
                'amount'                    => 'required|integer|min:1',
                'payment_date'              => 'required|date',
                'reference_number'          => 'nullable|string|max:100',
                'notes'                     => 'nullable|string',
                'allocations'               => 'nullable|array',
                'allocations.*.invoice_id'  => 'required|integer|distinct|exists:invoices,id',
                'allocations.*.amount'      => 'required|integer|min:1',
            ]);

            $payment = DB::transaction(function () use ($validated) {
                $allocations = $this->resolveAllocations($validated);

                // The payment belongs to the branch of the (first) invoice it pays.
                $branch = Invoice::withoutGlobalScope('branch')->with('branch')->find(array_key_first($allocations))?->branch
                    ?? CurrentBranch::branch();

                $payment = Payment::create([
                    'branch_id'             => $branch?->id,
                    'receipt_number'        => $this->nextReceiptNumber($branch?->receipt_prefix ?: 'RC'),
                    'customer_id'           => $validated['customer_id'],
                    'payment_channel_id'    => $validated['payment_channel_id'],
                    'amount'                => $validated['amount'],
                    'payment_date'          => $validated['payment_date'],
                    'reference_number'      => $validated['reference_number'] ?? null,
                    // Who received it: the logged-in account (and its staff record, if any).
                    'received_by'           => auth()->user()?->employee?->id,
                    'entered_by'            => auth()->id(),
                    'notes'                 => $validated['notes'] ?? null,
                    'status'                => 'completed',
                ]);

                foreach ($allocations as $invoiceId => $amount) {
                    $payment->allocations()->create(['invoice_id' => $invoiceId, 'amount' => $amount]);
                }

                Invoice::whereIn('id', array_keys($allocations))->get()->each->refreshPaymentStatus();

                return $payment;
            });

            return response()->json([
                'message'   => 'Created successfully',
                'data'      => ['id' => $payment->id, 'receipt_number' => $payment->receipt_number],
            ], 201);
        }, 'Failed to create');
    }

    // Undo a payment: the invoices it paid become unpaid again.
    public function reverse(Payment $payment)
    {
        return $this->attempt(function () use ($payment) {
            if ($payment->status === 'reversed') {
                throw ValidationException::withMessages(['payment' => 'This payment is already reversed.']);
            }

            DB::transaction(function () use ($payment) {
                $payment->update(['status' => 'reversed']);
                Invoice::whereIn('id', $payment->allocations()->pluck('invoice_id'))->get()->each->refreshPaymentStatus();
            });

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    // [invoice_id => amount], checked against each invoice's remaining balance.
    private function resolveAllocations(array $data): array
    {
        $amount = (int) $data['amount'];

        //:::::::::::::::::::::::::::::::::::: GIVEN BY THE CASHIER
        if (!empty($data['allocations'])) {
            $allocations = collect($data['allocations'])->mapWithKeys(fn ($a) => [(int) $a['invoice_id'] => (int) $a['amount']]);

            if ($allocations->sum() !== $amount) {
                throw ValidationException::withMessages(['allocations' => 'The allocated amounts must add up to the payment amount.']);
            }

            $invoices = Invoice::whereIn('id', $allocations->keys())->lockForUpdate()->get()->keyBy('id');
            foreach ($allocations as $invoiceId => $value) {
                $invoice = $invoices[$invoiceId];
                if ($invoice->customer_id !== (int) $data['customer_id']) {
                    throw ValidationException::withMessages(['allocations' => "Invoice {$invoice->invoice_number} belongs to another customer."]);
                }
                if ($invoice->status === 'cancelled') {
                    throw ValidationException::withMessages(['allocations' => "Invoice {$invoice->invoice_number} is cancelled."]);
                }
                if ($invoice->status === 'draft') {
                    throw ValidationException::withMessages(['allocations' => "Invoice {$invoice->invoice_number} is a draft: issue it first."]);
                }
                if ($value > $invoice->remaining) {
                    throw ValidationException::withMessages(['allocations' => "Invoice {$invoice->invoice_number}: only {$invoice->remaining} remains to pay."]);
                }
            }

            return $allocations->all();
        }

        //:::::::::::::::::::::::::::::::::::: AUTOMATIC
        $outstanding = app(InvoiceController::class)
            ->outstanding(new Request(['customer_id' => $data['customer_id']]))
            ->getData(true)['data'];

        $left = $amount;
        $allocations = [];
        foreach ($outstanding as $invoice) {
            if ($left <= 0) {
                break;
            }
            $part = min($left, (int) $invoice['remaining']);
            $allocations[$invoice['id']] = $part;
            $left -= $part;
        }

        if ($left > 0) {
            $due = $amount - $left;
            throw ValidationException::withMessages(['amount' => "The amount is more than the customer owes ({$due})."]);
        }

        return $allocations;
    }

    // RC261210-0001: branch prefix + date (YYMMDD) + running number for the day.
    private function nextReceiptNumber(string $prefix = 'RC'): string
    {
        $base = $prefix . now()->format('ymd') . '-';

        // Across all branches: the number must be unique everywhere.
        $last = Payment::withoutGlobalScope('branch')->where('receipt_number', 'like', $base . '%')
            ->orderByDesc('receipt_number')
            ->lockForUpdate()
            ->value('receipt_number');

        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
