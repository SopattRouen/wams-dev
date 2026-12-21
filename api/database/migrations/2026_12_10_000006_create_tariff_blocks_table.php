<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Price per m3 by block. A single flat price is one block: from 0, no upper limit, 2300 riel
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tariff_blocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->foreignId('tariff_id')->constrained('tariffs')->cascadeOnDelete();
            $table->unsignedInteger('from_m3')->default(0);
            $table->unsignedInteger('to_m3')->nullable()->comment('NULL = no upper limit');
            $table->unsignedInteger('rate')->comment('riel per m3');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariff_blocks');
    }
};
