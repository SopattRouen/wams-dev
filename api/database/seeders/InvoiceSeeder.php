<?php

namespace Database\Seeders;

use App\Models\Billing\BillingPeriod;
use App\Services\InvoiceGenerator;
use Illuminate\Database\Seeder;

// Needs MeterReadingSeeder. Invoices the period's readings that have no
// invoice yet, the same way the "Generate invoices" button does.
class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $period = BillingPeriod::where('year', 2026)->where('month', 11)->firstOrFail();
        app(InvoiceGenerator::class)->generate($period);
    }
}
