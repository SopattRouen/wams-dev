<?php

namespace Database\Seeders;

use App\Models\Billing\BillingPeriod;
use Illuminate\Database\Seeder;

// November and December 2026, left open so readings and invoices can still be added.
class BillingPeriodSeeder extends Seeder
{
    public function run(): void
    {
        BillingPeriod::firstOrCreate(['year' => 2026, 'month' => 11], [
            'period_from'        => '2026-11-01',
            'period_to'          => '2026-11-30',
            'invoice_date'       => '2026-12-08',
            'payment_start_date' => '2026-12-08',
            'due_date'           => '2026-12-18',
            'is_closed'          => false,
        ]);

        BillingPeriod::firstOrCreate(['year' => 2026, 'month' => 12], [
            'period_from'        => '2026-12-01',
            'period_to'          => '2026-12-31',
            'invoice_date'       => '2027-01-08',
            'payment_start_date' => '2027-01-08',
            'due_date'           => '2027-01-18',
            'is_closed'          => false,
        ]);
    }
}
