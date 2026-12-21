<?php

namespace Database\Seeders;

use App\Models\Billing\BillingPeriod;
use App\Models\Billing\MeterReading;
use App\Models\Customer\Meter;
use App\Models\Master\Employee;
use Illuminate\Database\Seeder;

// Needs MeterSeeder, BillingPeriodSeeder and EmployeeSeeder.
// 11/2026 on the old 15mm meter 2327; 12/2026 on the new 20mm meter 2328
// (0 → 12 m³, not invoiced yet: priced with "Residential 2026 · DI 20mm").
class MeterReadingSeeder extends Seeder
{
    public function run(): void
    {
        $meter = Meter::where('meter_number', '2327')->firstOrFail();
        $period = BillingPeriod::where('year', 2026)->where('month', 11)->firstOrFail();

        MeterReading::firstOrCreate(['meter_id' => $meter->id, 'billing_period_id' => $period->id], [
            'previous_reading' => 298,
            'current_reading'  => 301,
            'consumption'      => 3,
            'reading_date'     => '2026-11-30',
            'reading_type'     => 'actual',
            'read_by'          => Employee::where('employee_code', 'EMP-004')->value('id'),
        ]);

        $newMeter = Meter::where('meter_number', '2328')->firstOrFail();
        $december = BillingPeriod::where('year', 2026)->where('month', 12)->firstOrFail();

        MeterReading::firstOrCreate(['meter_id' => $newMeter->id, 'billing_period_id' => $december->id], [
            'previous_reading' => 0,
            'current_reading'  => 12,
            'consumption'      => 12,
            'reading_date'     => '2026-12-10',
            'reading_type'     => 'actual',
            'read_by'          => Employee::where('employee_code', 'EMP-004')->value('id'),
        ]);
    }
}
