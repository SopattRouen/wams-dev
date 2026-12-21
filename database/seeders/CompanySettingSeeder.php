<?php

namespace Database\Seeders;

use App\Models\Master\CompanySetting;
use Illuminate\Database\Seeder;

// The single company-settings row (name, address, phones printed on invoices).
class CompanySettingSeeder extends Seeder
{
    public function run(): void
    {
        $setting = CompanySetting::current();
        // The address only when none was picked yet.
        if (! $setting->province_id) {
            $setting->update(SampleAddress::ids());
        }
        $setting->update([
            'name_kh'          => $setting->name_kh ?: 'ស្ថានីយ៍ចែកចាយទឹកស្អាតស្រុកកែវសីមា',
            'name_en'          => $setting->name_en ?: 'Keo Seima Water Supply Station',
            'phones'           => $setting->phones ?: '092 222 152 / 097 248 2222 / 088 8888 417',
            'invoice_prefix'   => $setting->invoice_prefix ?: 'INV',
            'invoice_notes_kh' => $setting->invoice_notes_kh ?: "សូមបង់ប្រាក់មុនថ្ងៃផុតកំណត់ ដើម្បីជៀសវាងការផ្តាច់ទឹក។\nសូមអរគុណ!",
            'due_days'         => $setting->due_days ?: 10,
        ]);
    }
}
