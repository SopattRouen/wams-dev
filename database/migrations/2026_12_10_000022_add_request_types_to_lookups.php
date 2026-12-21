<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Service request types become a Master-data list (labels only: no logic
// depends on a particular type).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE service_requests DROP CONSTRAINT IF EXISTS service_requests_request_type_check');

        $now = now();
        foreach ([
            ['leak', 'លេចធ្លាយ', 'Leak', 'error'],
            ['no_water', 'គ្មានទឹក', 'No Water', 'warning'],
            ['new_connection', 'តភ្ជាប់ថ្មី', 'New Connection', 'primary'],
            ['meter_fault', 'នាឡិកាខូច', 'Meter Fault', 'warning'],
            ['billing_complaint', 'បណ្តឹងវិក្កយបត្រ', 'Billing Complaint', 'info'],
            ['disconnection', 'ផ្តាច់ទឹក', 'Disconnection', 'secondary'],
            ['reconnection', 'តភ្ជាប់ឡើងវិញ', 'Reconnection', 'success'],
            ['other', 'ផ្សេងៗ', 'Other', 'secondary'],
        ] as $i => [$code, $kh, $en, $color]) {
            DB::table('lookups')->insertOrIgnore([
                'group' => 'request_type', 'code' => $code, 'name_kh' => $kh, 'name_en' => $en, 'color' => $color,
                'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('lookups')->where('group', 'request_type')->delete();
    }
};
