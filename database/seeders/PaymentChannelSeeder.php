<?php

namespace Database\Seeders;

use App\Models\Master\PaymentChannel;
use Illuminate\Database\Seeder;

class PaymentChannelSeeder extends Seeder
{
    public function run(): void
    {
        PaymentChannel::firstOrCreate(['code' => 'CASH'], [
            'name'            => 'សាច់ប្រាក់ (Cash)',
            'show_on_invoice' => true,
            'is_active'       => true,
            'sort_order'      => 0,
        ]);
    }
}
