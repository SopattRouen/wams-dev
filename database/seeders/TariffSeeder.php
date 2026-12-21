<?php

namespace Database\Seeders;

use App\Models\Master\Tariff;
use App\Models\Master\Zone;
use Illuminate\Database\Seeder;

// Needs ZoneSeeder.
// - Residential 2026: the general tariff (no branch / zone / size limit).
// - Residential 2026 · DI 20mm: only 20mm meters in zone DI; being more
//   specific, invoices use it over the general one for those meters.
// The last price block of each has no upper limit.
class TariffSeeder extends Seeder
{
    public function run(): void
    {
        $this->tariff('Residential 2026', [
            'customer_type'  => 'residential',
            'meter_rent'     => 1000,
            'effective_from' => '2026-01-01',
            'is_active'      => true,
        ], [
            ['from_m3' => 0, 'to_m3' => 10, 'rate' => 2300],
            ['from_m3' => 10, 'to_m3' => 20, 'rate' => 2500],
            ['from_m3' => 20, 'to_m3' => null, 'rate' => 2800],
        ]);

        $di = Zone::withoutGlobalScope('branch')->where('code', 'DI')->first();
        if ($di) {
            $this->tariff('Residential 2026 · DI 20mm', [
                'customer_type'  => 'residential',
                'branch_id'      => $di->branch_id,
                'zone_ids'       => [$di->id],
                'meter_sizes'    => ['20mm'],
                'meter_rent'     => 1500,
                'effective_from' => '2026-01-01',
                'is_active'      => true,
            ], [
                ['from_m3' => 0, 'to_m3' => 10, 'rate' => 2600],
                ['from_m3' => 10, 'to_m3' => 20, 'rate' => 2800],
                ['from_m3' => 20, 'to_m3' => null, 'rate' => 3100],
            ]);
        }
    }

    private function tariff(string $name, array $attributes, array $blocks): void
    {
        $tariff = Tariff::firstOrCreate(['name' => $name], $attributes);

        if ($tariff->blocks()->doesntExist()) {
            $tariff->blocks()->createMany($blocks);
        }
    }
}
