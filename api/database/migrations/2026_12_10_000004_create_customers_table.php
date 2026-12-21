<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// អតិថិជន 873-000420, name and address (village, commune, district, province)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('customer_code', 20)->unique();  // 873-000420
            $table->string('full_name', 150);               // Khmer name as printed
            $table->string('full_name_en', 150)->nullable();
            $table->enum('customer_type', ['residential', 'commercial', 'industrial', 'government'])->default('residential');
            $table->string('national_id', 50)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('village', 100)->nullable();     // ភូមិ
            $table->string('commune', 100)->nullable();     // ឃុំ
            $table->string('district', 100)->nullable();    // ស្រុក
            $table->string('province', 100)->nullable();    // ខេត្ត
            $table->enum('status', ['active', 'inactive', 'suspended', 'disconnected'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index('full_name');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
