<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// លេខនាឡិកាស្ទង់ METER 2339, METER SIZE 15mm
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meters', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('meter_number', 50)->unique();   // 2339
            $table->foreignId('connection_id')->nullable()->constrained('connections')->nullOnDelete();
            $table->string('meter_size', 20)->default('15mm');
            $table->unsignedInteger('initial_reading')->default(0);
            $table->date('installed_at')->nullable();
            $table->date('removed_at')->nullable();
            $table->enum('status', ['active', 'faulty', 'replaced', 'removed'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meters');
    }
};
