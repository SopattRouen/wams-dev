<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Reading types become a Master-data list too (only labels: no logic
// depends on them except the default "actual", which can't be removed).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE meter_readings DROP CONSTRAINT IF EXISTS meter_readings_reading_type_check');

        $now = now();
        foreach ([
            ['actual', 'អំណានជាក់ស្តែង', 'Actual', 'success'],
            ['estimated', 'ប៉ាន់ស្មាន', 'Estimated', 'warning'],
            ['customer_reported', 'អតិថិជនរាយការណ៍', 'Customer Reported', 'info'],
        ] as $i => [$code, $kh, $en, $color]) {
            DB::table('lookups')->insertOrIgnore([
                'group' => 'reading_type', 'code' => $code, 'name_kh' => $kh, 'name_en' => $en, 'color' => $color,
                'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('lookups')->where('group', 'reading_type')->delete();
    }
};
