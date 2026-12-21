<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

// Every row of the `config` table. A key that already exists is left alone,
// so re-seeding never undoes a change made in Settings → Config.
class ConfigSeeder extends Seeder
{
    public function run(): void
    {
        $configs = [
            'root_user' => [
                ['username' => DatabaseSeeder::rootUsername()],
                'Root user configuration for system access.',
            ],
            'datetime_format' => [
                [
                    'formats' => [
                        ['id' => 1, 'format' => 'dd-mmm-yyyy HH:MM'],
                        ['id' => 2, 'format' => 'dd/mmm/yyyy HH:MM'],
                        ['id' => 3, 'format' => 'yyyy-mmm-dd HH:MM'],
                    ],
                    'active' => 1,
                ],
                'Supported datetime formats and active selection.',
            ],
            'font' => [
                [
                    'fonts' => [
                        ['id' => 1, 'name' => 'Siemreap'],
                        ['id' => 2, 'name' => 'Noto Sans Khmer'],
                        ['id' => 3, 'name' => 'Hanuman'],
                        ['id' => 4, 'name' => 'Suwannaphum'],
                        ['id' => 5, 'name' => 'Nokora'],
                        ['id' => 6, 'name' => 'Kantumruy Pro'],
                    ],
                    'active' => 1,
                ],
                'Supported fonts and active selection.',
            ],
            'app_config' => [
                ['app_name' => 'WAMS', 'layout' => 'vertical', 'skin' => 'default'],
                'General configuration for the application',
            ],
        ];

        foreach ($configs as $key => [$value, $description]) {
            if (DB::table('config')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('config')->insert([
                'key' => $key,
                'value' => json_encode($value),
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
