<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

// The sample address of the seeded data, picked from the address list
// (migration 000024): ភូមិអូរអាម ឃុំស្រែខ្ទុម ស្រុកកែវសីមា ខេត្តមណ្ឌលគិរី.
class SampleAddress
{
    public static function ids(): array
    {
        $province = DB::table('provinces')->where('name_kh', 'មណ្ឌលគិរី')->value('id');
        $district = DB::table('districts')->where('province_id', $province)->where('name_kh', 'កែវសីមា')->value('id');
        $commune = DB::table('communes')->where('district_id', $district)->where('name_kh', 'ស្រែខ្ទុម')->value('id');
        $village = DB::table('villages')->where('commune_id', $commune)->where('name_kh', 'អូរអាម')->value('id');

        return ['province_id' => $province, 'district_id' => $district, 'commune_id' => $commune, 'village_id' => $village];
    }
}
