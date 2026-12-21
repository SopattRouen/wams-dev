<?php

namespace Database\Seeders;

use App\Models\Auth\Role;
use App\Models\Master\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Needs EmployeeSeeder (and RoleSeeder for the roles).
// Employees are staff records (who reads meters, who receives payments);
// signing in to the app needs a user account. One per seeded employee:
// login = the employee's username or phone, password = DEFAULT_PASSWORD,
// role = the matching role, branch = the employee's branch (so they only
// see that branch). Re-running never resets a password.
class StaffUserSeeder extends Seeder
{
    private const ROLES = [
        'admin'        => 'Admin',
        'manager'      => 'Manager',
        'meter_reader' => 'Meter Reader',
        'cashier'      => 'Cashier',
        'technician'   => 'Technician',
    ];

    public function run(): void
    {
        $employees = Employee::withoutGlobalScope('branch')
            ->whereIn('employee_code', ['EMP-004', 'EMP-005', 'EMP-006', 'EMP-007'])
            ->orderBy('employee_code')
            ->get();

        foreach ($employees as $employee) {
            $user = User::firstOrNew(['email' => $employee->username]);
            if (! $user->exists) {
                $user->forceFill([
                    'name'              => $employee->full_name,
                    'title'             => self::ROLES[$employee->role] ?? null,
                    'phone_number'      => $employee->phone,
                    'branch_id'         => $employee->branch_id,
                    'is_active'         => true,
                    'email_verified_at' => now(),
                    'password'          => Hash::make(DatabaseSeeder::DEFAULT_PASSWORD),
                ])->save();
            }

            if ($role = Role::where('name', self::ROLES[$employee->role] ?? '')->first()) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }

            $this->command?->info("User [{$employee->username} / {$employee->phone}] {$employee->full_name} ({$role?->name})");
        }
    }
}
