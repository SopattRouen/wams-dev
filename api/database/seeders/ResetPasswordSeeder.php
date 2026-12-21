<?php

namespace Database\Seeders;

use App\Models\Auth\Config;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Sets the seed password (DatabaseSeeder::DEFAULT_PASSWORD, MCC@#123) on the
// system accounts:
// the root user + every Admin account.
// Their sessions are ended, so everyone logs in again with the new password.
//
// Self-registered accounts (Guest role) are never touched — a known password
// on them would let anyone log in as them.
//
// Not part of DatabaseSeeder; run it on its own when needed:
//   php artisan db:seed --class=ResetPasswordSeeder --force
class ResetPasswordSeeder extends Seeder
{
    // Same password the seeders give new accounts (MCC@#123).
    private const PASSWORD = DatabaseSeeder::DEFAULT_PASSWORD;

    private const STAFF_ROLES = ['Admin'];

    // The root user DatabaseSeeder creates — used as well as the root_user
    // config row, so root is still reset if that row is missing or differs.
    private const SEEDED_ROOT_LOGIN = 'roeunsophat';

    public function run(): void
    {
        $rootLogins = array_values(array_unique(array_filter([
            Config::where('key', 'root_user')->first()?->value['username'] ?? null,
            self::SEEDED_ROOT_LOGIN,
        ])));

        // Root has no role, so it is matched by login only — make sure it exists.
        $rootIds = DB::table('users')->whereNull('deleted_at')->whereIn('email', $rootLogins)->pluck('id');
        if ($rootIds->isEmpty()) {
            $this->command->error('Root user not found (looked for: '.implode(', ', $rootLogins).') — its password is NOT reset.');
        }

        $ids = DB::table('users')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($rootIds) {
                $q->whereIn('id', DB::table('user_role')
                    ->join('roles', 'roles.id', '=', 'user_role.role_id')
                    ->whereIn('roles.name', self::STAFF_ROLES)
                    ->select('user_role.user_id'))
                    ->orWhereIn('id', $rootIds);
            })
            ->pluck('id');

        // bcrypt is slow on purpose — hash once, write it to every row.
        $hash = Hash::make(self::PASSWORD);

        DB::transaction(function () use ($ids, $hash) {
            DB::table('users')->whereIn('id', $ids)->update([
                'password' => $hash,
                'remember_token' => null,
                'updated_at' => now(),
            ]);

            // Log everyone out: they must sign in with the new password.
            DB::table('sessions')->whereIn('user_id', $ids)->delete();
        });

        $roots = DB::table('users')->whereIn('id', $rootIds)->pluck('email')->implode(', ');
        $this->command->info('Password reset to '.self::PASSWORD." for {$ids->count()} account(s).");
        $this->command->info('Root user reset: '.($roots ?: 'none'));
    }
}
