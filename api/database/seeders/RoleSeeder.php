<?php

namespace Database\Seeders;

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use Illuminate\Database\Seeder;

// Every role and its permissions (needs PermissionSeeder first).
// Admin has every permission.
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            // Auto-assigned to self-registered accounts (AuthController::register()).
            'Guest' => [],
            'Admin' => Permission::pluck('id'),

            // ── Water authority staff ──
            'Manager' => $this->ids([
                'view-billing-dashboard',
                'view-collection-report', 'export-collection-report', 'view-debt-report', 'export-debt-report',
                'view-customers', 'create-customers', 'edit-customers',
                'view-connections', 'create-connections', 'edit-connections',
                'view-meters', 'create-meters', 'edit-meters',
                'view-billing-periods', 'create-billing-periods', 'edit-billing-periods', 'close-billing-periods',
                'view-meter-readings', 'create-meter-readings', 'edit-meter-readings', 'delete-meter-readings',
                'view-invoices', 'generate-invoices', 'delete-invoices',
                'view-payments', 'create-payments', 'reverse-payments',
                'view-service-requests', 'create-service-requests', 'edit-service-requests', 'update-status-service-requests',
                'view-zones', 'view-tariffs', 'view-payment-channels', 'view-employees',
                'view-customer-types', 'view-meter-sizes', 'view-reading-types', 'view-request-types',
            ]),
            'Meter Reader' => $this->ids([
                'view-connections', 'view-meters',
                'view-meter-readings', 'create-meter-readings', 'edit-meter-readings',
                // Registers new customers in the field (mobile app), with
                // their connection and meter, in one request.
                'create-customers', 'create-connections', 'create-meters',
            ]),
            'Cashier' => $this->ids([
                'view-collection-report', 'view-debt-report',
                'view-customers', 'view-invoices',
                'view-payments', 'create-payments',
            ]),
            'Technician' => $this->ids([
                'view-customers', 'view-connections', 'view-meters', 'edit-meters',
                'view-service-requests', 'update-status-service-requests',
            ]),
        ];

        // Only missing roles are created, with their default permissions; an
        // existing role (deleted ones included) keeps what was set on the
        // Permissions page. Admin has every permission: it only gets the
        // new ones added (nothing is taken away).
        foreach ($roles as $name => $permissionIds) {
            $role = Role::withTrashed()->firstOrCreate(['name' => $name], ['is_active' => true]);
            $ids = collect($permissionIds)->unique()->values()->all();
            if ($role->wasRecentlyCreated) {
                $role->permissions()->sync($ids);
            } elseif ($name === 'Admin') {
                $role->permissions()->syncWithoutDetaching($ids);
            }
            $this->command?->info("Role: [{$name}] → ".count($role->permissions()->get()).' permission(s).');
        }
    }

    private function ids(array $names)
    {
        return Permission::whereIn('name', $names)->pluck('id');
    }
}
