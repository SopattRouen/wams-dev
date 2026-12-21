<?php

namespace App\Services;

use App\Models\Auth\Role;
use App\Models\Master\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Employees sign in with a user account (employees.user_id). This keeps the
 * pair in step, whichever side is edited:
 *   employee.username ↔ user.email (the login)   employee.full_name ↔ user.name
 *   phone, branch, active, password (same hash)
 * and gives the user the role matching the employee's job (Meter Reader…),
 * keeping any other role it has.
 */
class StaffAccount
{
    // Employee job → user role (RoleSeeder names).
    public const ROLES = [
        'admin'        => 'Admin',
        'manager'      => 'Manager',
        'meter_reader' => 'Meter Reader',
        'cashier'      => 'Cashier',
        'technician'   => 'Technician',
    ];

    // Logins: letters, digits, . _ - @ — no spaces (e.g. sok.dara, emp004).
    public const USERNAME_RULE = 'regex:/^[A-Za-z0-9._@-]+$/';

    /** The employee's user, created or updated from it. */
    public function syncFromEmployee(Employee $employee, ?string $plainPassword = null, ?array $branchIds = null): User
    {
        $user = $employee->user_id ? User::find($employee->user_id) : null;
        $user ??= User::whereRaw('lower(email) = ?', [strtolower($employee->username)])
            ->whereDoesntHave('employee')->first();

        // The login must not belong to another account.
        $taken = User::whereRaw('lower(email) = ?', [strtolower($employee->username)])
            ->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['username' => 'This username is already used by another user account.']);
        }
        if ($employee->phone && User::where('phone_number', $employee->phone)->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
            throw ValidationException::withMessages(['phone' => 'This phone number is already used by another user account.']);
        }

        $user ??= new User(['is_register_user' => false]);
        $user->forceFill([
            'name'         => $employee->full_name,
            'email'        => $employee->username,
            'phone_number' => $employee->phone ?: $user->phone_number,
            'branch_id'    => $employee->branch_id,
            'is_active'    => (bool) $employee->is_active,
        ]);
        if ($plainPassword) {
            $user->password = Hash::make($plainPassword);
        } elseif (!$user->exists) {
            $user->password = $employee->password; // already hashed
        }
        if (!$user->exists) {
            $user->email_verified_at = now();
        }
        $user->save();

        // Its branches: the ones given (first = home), else the home branch
        // plus the others it already had.
        $branchIds ??= [$employee->branch_id, ...$user->branchIds()];
        $user->syncBranches([$employee->branch_id, ...$branchIds]);

        $this->syncJobRole($user, $employee->role);

        if ($employee->user_id !== $user->id) {
            $employee->forceFill(['user_id' => $user->id])->saveQuietly();
        }

        return $user;
    }

    /** The user's employee (if linked), updated from the user. */
    public function syncFromUser(User $user, ?string $plainPassword = null): void
    {
        $employee = Employee::withoutGlobalScope('branch')->where('user_id', $user->id)->first();
        if (!$employee) {
            return;
        }
        $employee->forceFill([
            'full_name' => $user->name,
            'username'  => $user->email,
            'phone'     => $user->phone_number,
            'branch_id' => $user->branch_id ?? $employee->branch_id,
            'is_active' => (bool) $user->is_active,
        ]);
        if ($plainPassword) {
            $employee->password = $plainPassword; // the model hashes it
        }
        $employee->saveQuietly();
    }

    // Give the role of the job; drop roles of the other jobs, keep the rest.
    private function syncJobRole(User $user, ?string $job): void
    {
        $jobRoleIds = Role::whereIn('name', array_values(self::ROLES))->pluck('id', 'name');
        $wanted = $jobRoleIds[self::ROLES[$job] ?? ''] ?? null;

        $user->roles()->detach($jobRoleIds->except(self::ROLES[$job] ?? '')->values()->all());
        if ($wanted) {
            $user->roles()->syncWithoutDetaching([$wanted]);
        }
    }
}
