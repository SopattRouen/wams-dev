<?php

namespace Database\Seeders;

use App\Models\Billing\Invoice;
use App\Models\Billing\Payment;
use App\Models\Customer\Connection;
use App\Models\Master\PaymentChannel;
use Illuminate\Database\Seeder;

// Needs InvoiceSeeder and PaymentChannelSeeder. Pays the connection's
// invoice in full with one cash payment.
class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        if (Payment::where('receipt_number', 'RC261210-0001')->exists()) {
            return;
        }

        $invoice = Invoice::where('connection_id', Connection::where('location_code', 'DI-0227')->value('id'))
            ->latest('id')
            ->first();
        if (!$invoice || $invoice->remaining <= 0) {
            return;
        }

        $payment = Payment::create([
            'receipt_number'     => 'RC261210-0001',
            'customer_id'        => $invoice->customer_id,
            'payment_channel_id' => PaymentChannel::where('code', 'CASH')->value('id'),
            'amount'             => $invoice->remaining,
            'payment_date'       => '2026-12-10',
            'status'             => 'completed',
        ]);
        $payment->allocations()->create(['invoice_id' => $invoice->id, 'amount' => $payment->amount]);
        $invoice->refreshPaymentStatus();
    }
}
