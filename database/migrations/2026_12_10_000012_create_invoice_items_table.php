<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The charge lines in the table body:
 *   water_usage  from 0 to 8  qty 8  rate 2,300  amount 18,400
 *   meter_rent   ថែទាំនាឡិកា         rate 1,000  amount  1,000
 * With block pricing there is one water_usage line per block used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->enum('item_type', ['water_usage', 'meter_rent', 'penalty', 'reconnection_fee', 'other']);
            $table->string('description')->nullable();       // ថែទាំនាឡិកា
            $table->unsignedInteger('from_m3')->nullable();  // 0
            $table->unsignedInteger('to_m3')->nullable();    // 8
            $table->unsignedInteger('quantity')->default(1); // 8
            $table->unsignedInteger('rate');                 // 2,300
            $table->bigInteger('amount');                    // 18,400
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
