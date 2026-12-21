<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// គិតចាប់ពីថ្ងៃទី FROM 01-11-2026 / ដល់ថ្ងៃទី TO 30-11-2026
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_periods', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->unsignedSmallInteger('year');           // 2026
            $table->unsignedTinyInteger('month');           // 11  (ខែ 11 ឆ្នាំ 2026)
            $table->date('period_from');                    // 01-11-2026
            $table->date('period_to');                      // 30-11-2026
            $table->date('invoice_date');                   // 08-12-2026
            $table->date('payment_start_date');             // ថ្ងៃចាប់ផ្តើមទទួលប្រាក់ 08-12-2026
            $table->date('due_date');                       // ថ្ងៃផុតកំណត់ 18-12-2026
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_periods');
    }
};
