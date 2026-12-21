<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The tear-off slip: ថ្ងៃបង់ប្រាក់ PAY DATE / ប្រាក់បានបង់ PAY AMOUNT / អ្នកទទួលប្រាក់ RECEIVER
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('receipt_number', 30)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('payment_channel_id')->constrained('payment_channels')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->dateTime('payment_date')->useCurrent();
            $table->string('reference_number', 100)->nullable()->comment('Bank / Wing transaction ID');
            $table->foreignId('received_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->enum('status', ['pending', 'completed', 'reversed'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('payment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
