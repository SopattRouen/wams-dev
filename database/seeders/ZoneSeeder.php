<?php

namespace Database\Seeders;

use App\Models\Master\Zone;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        Zone::firstOrCreate(['code' => 'DI'], ['name' => 'ភូមិអូររអាម']);
    }
}
