<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Matches the printed invoice. Values are copied (snapshotted) when the invoice
 * is generated so a reprint always shows the same numbers, even if the tariff,
 * meter or customer address changes later.
 *
 * Example (INV2612-000357):
 *   balance_brought_forward   219,400   ប្រាក់ជំពាក់ពេលមុន
 * - payment_received           49,300   ប្រាក់បានទទួល
 * = balance_at_billing_date   170,100   ជំពាក់សរុបនៅថ្ងៃធ្វើវិក្កយបត្រ
 * + current_charges            19,400   (18,400 water + 1,000 meter rent)
 * = total_balance             189,500   TOTAL BALANCE
 *   total_due                 189,500   ប្រាក់ត្រូវបង់ TOTAL DUE
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('invoice_number', 30)->unique();  // INV2612-000357 (also the barcode)
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('connection_id')->constrained('connections')->restrictOnDelete();
            $table->foreignId('meter_id')->constrained('meters')->restrictOnDelete();
            $table->foreignId('billing_period_id')->constrained('billing_periods')->restrictOnDelete();
            $table->foreignId('meter_reading_id')->nullable()->unique()->constrained('meter_readings')->nullOnDelete();

            // Dates
            $table->date('invoice_date');                    // 08-12-2026
            $table->date('payment_start_date');              // 08-12-2026
            $table->date('period_from');                     // 01-11-2026
            $table->date('period_to');                       // 30-11-2026
            $table->date('due_date');                        // 18-12-2026

            // Snapshot of what is printed in the header
            $table->string('zone_label', 50)->nullable();    // D(DI DII)
            $table->string('location_code', 30);             // DIII-0232
            $table->string('meter_number', 50);              // 2339
            $table->string('meter_size', 20)->nullable();    // 15mm
            $table->unsignedInteger('previous_reading');     // 909
            $table->unsignedInteger('current_reading');      // 917
            $table->unsignedInteger('consumption');          // 8

            // Balance section (riel)
            $table->date('last_payment_date')->nullable();   // 08-06-2024 printed next to the balance lines
            $table->bigInteger('balance_brought_forward')->default(0);  // 219,400
            $table->bigInteger('payment_received')->default(0);         // 49,300
            $table->bigInteger('balance_at_billing_date')->default(0);  // 170,100
            $table->bigInteger('current_charges')->default(0);          // 19,400
            $table->bigInteger('total_balance')->default(0);            // 189,500
            $table->bigInteger('total_due')->default(0);                // 189,500

            // Filled in when the customer pays (PAY DATE / PAY AMOUNT / RECEIVER)
            $table->bigInteger('amount_paid')->default(0);
            $table->date('paid_date')->nullable();

            $table->enum('status', ['draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled'])->default('issued');
            $table->foreignId('created_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['connection_id', 'billing_period_id']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
