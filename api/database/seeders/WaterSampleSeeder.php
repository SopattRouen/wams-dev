<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One sample record per water-authority table — NOT part of DatabaseSeeder.
 *
 *   php artisan db:seed --class=WaterSampleSeeder     (all, in order)
 *   php artisan db:seed --class=ZoneSeeder            (just one table)
 *
 * Each table has its own seeder; they find what they depend on by code, so
 * run them in the order below. All are safe to run again.
 */
class WaterSampleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->call([
            CompanySettingSeeder::class,
            ZoneSeeder::class,
            EmployeeSeeder::class,
            StaffUserSeeder::class,
            TariffSeeder::class,
            PaymentChannelSeeder::class,
            CustomerSeeder::class,
            ConnectionSeeder::class,
            MeterSeeder::class,
            BillingPeriodSeeder::class,
            MeterReadingSeeder::class,
            InvoiceSeeder::class,
            PaymentSeeder::class,
            ServiceRequestSeeder::class,
        ]));
    }
}
