<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tariffs can be limited to a branch, some zones and some meter sizes
// (each empty = all). Invoices pick the matching tariff automatically, so a
// connection's own tariff becomes an optional override.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('customer_type')->constrained('branches')->nullOnDelete();
            $table->json('zone_ids')->nullable()->after('branch_id');
            $table->json('meter_sizes')->nullable()->after('zone_ids');
        });

        Schema::table('connections', function (Blueprint $table) {
            $table->foreignId('tariff_id')->nullable()->change();
        });

        // Existing connections switch to automatic matching.
        DB::table('connections')->update(['tariff_id' => null]);
    }

    public function down(): void
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['zone_ids', 'meter_sizes']);
        });
    }
};
