<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Invoice header: utility name, address, phone numbers, footer notes
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('name_kh');                      // ស្ថានីយ៍ចែកចាយទឹកស្អាតស្រុកកែវសីមា
            $table->string('name_en')->nullable();
            $table->string('address_kh')->nullable();       // ភូមិអូររអាម ឃុំស្រែខ្ទម ស្រុកកែវសីមា ខេត្តមណ្ឌលគិរី
            $table->string('phones')->nullable();           // 092 222 152 / 097 248 2222 / 088 8888 417
            $table->string('logo_path')->nullable();
            $table->string('invoice_prefix', 10)->default('INV');
            $table->text('invoice_notes_kh')->nullable();   // ចំណាំ (footer notes)
            $table->unsignedSmallInteger('due_days')->default(10)->comment('Days from invoice date to due date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
