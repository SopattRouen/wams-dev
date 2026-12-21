<?php

namespace Database\Seeders;

use App\Models\Auth\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// The root user (config root_user) — bypasses every permission check.
// Create the staff accounts from Users. Re-running never resets the password.
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => DatabaseSeeder::rootUsername()]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => 'ROEUN SOPHAT',
                'phone_number' => '060486849',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make(DatabaseSeeder::DEFAULT_PASSWORD),
            ])->save();
        }

        $this->command?->info("Root user [{$user->email}], password: ".DatabaseSeeder::DEFAULT_PASSWORD);

        // Staff accounts: [login, name, phone, role]. Missing ones are
        // created (default password); an existing one keeps its details and
        // only gets the role added (its other roles are kept).
        $staff = [
            ['honvichet', 'Hon Vichet', '088972729', 'Inspector'],
            ['chouenlengrotha', 'Chouen Lengrotha', '098737270', 'Inspector'],
        ];
        foreach ($staff as [$login, $name, $phone, $roleName]) {
            $account = User::firstOrNew(['email' => $login]);
            if (! $account->exists) {
                $account->forceFill([
                    'name' => $name,
                    'phone_number' => $phone,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => Hash::make(DatabaseSeeder::DEFAULT_PASSWORD),
                ])->save();
            }
            if ($role = Role::where('name', $roleName)->first()) {
                $account->roles()->syncWithoutDetaching([$role->id]);
            }
            $this->command?->info("User [{$login}] {$name} ({$roleName})");
        }
    }
}
