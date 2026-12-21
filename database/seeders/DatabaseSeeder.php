<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Password of the seeded root user (and ResetPasswordSeeder).
    // Only set when an account is first created — re-seeding never resets it.
    public const DEFAULT_PASSWORD = 'RMS@#123';

    // The root user's login — one place, so the user (UserSeeder) and the
    // root_user config (ConfigSeeder) always name the same account.
    public static function rootUsername(): string
    {
        return env('ROOT_USERNAME', 'roeunsophat');
    }

    public function run(): void
    {
        $this->call([
            ConfigSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,

            // Root user
            UserSeeder::class,

            TranslationSeeder::class,
        ]);
    }
}
