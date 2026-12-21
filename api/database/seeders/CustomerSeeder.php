<?php

namespace Database\Seeders;

use App\Models\Customer\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        Customer::firstOrCreate(['customer_code' => '873-000427'], [
            'full_name'     => 'ចាន់ សុវណ្ណ',
            'full_name_en'  => 'Chan Sovann',
            'customer_type' => 'residential',
            'phone'         => '0970366633',
            'status'        => 'active',
        ] + SampleAddress::ids());
    }
}
