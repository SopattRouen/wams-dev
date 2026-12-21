<?php

namespace Database\Seeders;

use App\Models\Billing\BillingPeriod;
use App\Models\Billing\MeterReading;
use App\Models\Customer\Connection;
use App\Models\Customer\Customer;
use App\Models\Customer\Meter;
use App\Models\Master\Zone;
use App\Services\InvoiceGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Test data for downloading / printing many invoices — NOT part of
 * DatabaseSeeder (and not for production):
 *
 *   php artisan db:seed --class=InvoiceLoadTestSeeder
 *   COUNT=500 php artisan db:seed --class=InvoiceLoadTestSeeder
 *
 * In the first branch: 4 zones (T1–T4), COUNT customers (default 2000)
 * spread over them, each with a connection, a 15mm meter and a reading in a
 * 06/2027 billing period; the invoices are issued with the real
 * InvoiceGenerator, then the period is closed (ready to download).
 *
 * The meters are installed on 2027-06-01, so earlier periods (e.g. an open
 * 05/2027) don't expect them. Safe to run again: existing records are kept
 * and only what is missing is added.
 */
class InvoiceLoadTestSeeder extends Seeder
{
    private const YEAR = 2027;
    private const MONTH = 6;

    private const FAMILY = ['សុខ', 'ចាន់', 'ហេង', 'លី', 'កែវ', 'ពៅ', 'រឿន', 'ម៉ៅ', 'អ៊ុំ', 'សេង', 'ឈិន', 'ញឹម', 'ទេព', 'ស៊ុន', 'យឹម', 'គង់'];
    private const GIVEN = ['ដារា', 'សុផាត់', 'ស្រីមុំ', 'សុវណ្ណារ៉ា', 'ម៉េង', 'ច័ន្ទ', 'សុភា', 'វិចិត្រ', 'បូរ៉ា', 'ស្រីនាង', 'រតនា', 'សំណាង', 'ពិសិដ្ឋ', 'ចន្ថា', 'សុខា', 'វណ្ណា', 'នារី', 'ធារ៉ា'];

    public function run(): void
    {
        $count = (int) (env('COUNT') ?: 2000);
        $branchId = DB::table('branches')->orderBy('id')->value('id');
        $address = SampleAddress::ids();

        DB::transaction(function () use ($count, $branchId, $address) {
            $zones = collect(['T1' => 'តំបន់សាកល្បង ១', 'T2' => 'តំបន់សាកល្បង ២', 'T3' => 'តំបន់សាកល្បង ៣', 'T4' => 'តំបន់សាកល្បង ៤'])
                ->map(fn ($name, $code) => Zone::withoutGlobalScopes()->firstOrCreate(
                    ['code' => $code, 'branch_id' => $branchId],
                    ['name' => $name],
                ))->values();

            $period = BillingPeriod::withoutGlobalScopes()->firstOrCreate(
                ['branch_id' => $branchId, 'year' => self::YEAR, 'month' => self::MONTH],
                [
                    'period_from'        => '2027-06-01',
                    'period_to'          => '2027-06-30',
                    'invoice_date'       => '2027-07-08',
                    'payment_start_date' => '2027-07-08',
                    'due_date'           => '2027-07-18',
                    'is_closed'          => false,
                ],
            );
            if ($period->is_closed) {
                $this->command?->warn('06/2027 is already closed: nothing to add.');

                return;
            }

            $perZone = (int) ceil($count / $zones->count());
            for ($n = 1; $n <= $count; $n++) {
                $zone = $zones[intdiv($n - 1, $perZone)];
                $inZone = ($n - 1) % $perZone + 1;
                $code = sprintf('T-%04d', $n);

                $customer = Customer::withoutGlobalScopes()->firstOrCreate(['customer_code' => $code], [
                    'full_name'     => self::FAMILY[$n % count(self::FAMILY)] . ' ' . self::GIVEN[intdiv($n, count(self::FAMILY)) % count(self::GIVEN)],
                    'customer_type' => 'residential',
                    'phone'         => sprintf('0977%06d', $n),
                    'status'        => 'active',
                    'branch_id'     => $branchId,
                    'house_no'      => (string) $n,
                ] + $address);

                $connection = Connection::firstOrCreate(['location_code' => sprintf('%s-%04d', $zone->code, $inZone)], [
                    'customer_id'     => $customer->id,
                    'zone_id'         => $zone->id,
                    'connection_date' => '2027-01-15',
                    'status'          => 'active',
                ] + $address);

                $start = ($n * 37) % 500;
                $meter = Meter::firstOrCreate(['meter_number' => $code], [
                    'connection_id'   => $connection->id,
                    'meter_size'      => '15mm',
                    'initial_reading' => $start,
                    'installed_at'    => '2027-06-01',
                    'status'          => 'active',
                ]);

                $used = 3 + ($n * 7) % 43; // 3–45 m³
                MeterReading::withoutGlobalScopes()->firstOrCreate(
                    ['meter_id' => $meter->id, 'billing_period_id' => $period->id],
                    [
                        'previous_reading' => $start,
                        'current_reading'  => $start + $used,
                        'consumption'      => $used,
                        'reading_date'     => '2027-06-28',
                        'reading_type'     => 'actual',
                    ],
                );

                if ($n % 250 === 0) {
                    $this->command?->info("  {$n} / {$count} customers");
                }
            }

            // Issue the invoices as the "Generate invoices" action does, then
            // close the period so its invoices can be downloaded.
            $result = app(InvoiceGenerator::class)->generate($period);
            $period->update(['is_closed' => true]);

            $this->command?->info("06/2027: {$result['created']} invoices created, {$result['issued']} issued"
                . ($result['skipped'] ? ', skipped: ' . json_encode($result['skipped']) : '') . '. Period closed.');
        });
    }
}
