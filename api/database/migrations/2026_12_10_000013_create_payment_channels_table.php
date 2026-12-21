<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// អតិថិជនអាចបង់ប្រាក់បានតាមរយៈ: Cash counter, AMK, ACLEDA, Wing ...
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_channels', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('code', 20)->unique();            // CASH, AMK, ACLEDA, WING
            $table->string('name', 100);
            $table->string('logo_path')->nullable();
            $table->boolean('show_on_invoice')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_channels');
    }
};
