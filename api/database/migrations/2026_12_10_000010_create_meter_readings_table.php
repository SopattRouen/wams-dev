<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// អំណានចាស់ PREVIOUS 909 / អំណានថ្មី CURRENT 917 / បរិមាណប្រើប្រាស់ CONSUMPTION 8
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->foreignId('meter_id')->constrained('meters')->restrictOnDelete();
            $table->foreignId('billing_period_id')->constrained('billing_periods')->restrictOnDelete();
            $table->unsignedInteger('previous_reading');
            $table->unsignedInteger('current_reading');
            $table->unsignedInteger('consumption')->comment('current - previous (m3)');
            $table->date('reading_date');
            $table->enum('reading_type', ['actual', 'estimated', 'customer_reported'])->default('actual');
            $table->foreignId('read_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['meter_id', 'billing_period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
