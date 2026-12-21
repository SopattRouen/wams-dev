<?php

namespace Database\Seeders;

use App\Models\Customer\Connection;
use App\Models\Customer\Customer;
use App\Models\Master\Zone;
use Illuminate\Database\Seeder;

// Needs CustomerSeeder, ZoneSeeder and TariffSeeder.
class ConnectionSeeder extends Seeder
{
    public function run(): void
    {
        Connection::firstOrCreate(['location_code' => 'DI-0227'], [
            'customer_id'     => Customer::where('customer_code', '873-000427')->value('id'),
            'zone_id'         => Zone::where('code', 'DI')->value('id'),
            'tariff_id'       => null, // priced by the matching tariff (Residential 2026)
            'latitude'        => 12.2597,
            'longitude'       => 106.9851,
            'connection_date' => '2025-01-15',
            'status'          => 'active',
        ] + SampleAddress::ids());
    }
}
