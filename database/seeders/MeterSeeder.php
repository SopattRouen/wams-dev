<?php

namespace Database\Seeders;

use App\Models\Customer\Connection;
use App\Models\Customer\Meter;
use Illuminate\Database\Seeder;

// Needs ConnectionSeeder.
// DI-0227 had a 15mm meter (2327, read up to 11/2026), replaced on
// 01-12-2026 by a new 20mm meter (2328) starting from 0. A connection has
// one active meter, so 2327 is marked replaced. From 12/2026 its readings
// go on 2328 and are priced with the "Residential 2026 · DI 20mm" tariff.
class MeterSeeder extends Seeder
{
    private const REPLACED_ON = '2026-12-01';

    public function run(): void
    {
        $connectionId = Connection::where('location_code', 'DI-0227')->value('id');

        $old = Meter::firstOrCreate(['meter_number' => '2327'], [
            'connection_id'   => $connectionId,
            'meter_size'      => '15mm',
            'initial_reading' => 280,
            'installed_at'    => '2025-01-15',
            'status'          => 'active',
        ]);

        if ($old->status === 'active') {
            $old->update(['status' => 'replaced', 'removed_at' => self::REPLACED_ON]);
        }

        Meter::firstOrCreate(['meter_number' => '2328'], [
            'connection_id'   => $connectionId,
            'meter_size'      => '20mm',
            'initial_reading' => 0,
            'installed_at'    => self::REPLACED_ON,
            'status'          => 'active',
        ]);
    }
}
