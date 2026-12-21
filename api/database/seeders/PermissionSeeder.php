<?php

namespace Database\Seeders;

use App\Models\Auth\Module;
use App\Models\Auth\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// The permission catalog: one module per screen.
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            // ─────────────────────────────────────────────────────── USER MANAGEMENT
            [
                'name' => 'User Management',
                'permissions' => [
                    'view-users',
                    'create-users',
                    'edit-users',
                    'delete-users',
                    'ban-users',
                    'logout-users',
                    'reset-password-users',
                    'toggle-is-reporter-user',
                    'grant-permission-users',
                    'update-permission-users',
                    'view-session-users',
                    'enable-2fa-users',
                    'disable-2fa-users',
                ],
            ],
            // ─────────────────────────────────────────────────────── DASHBOARD
            [
                'name' => 'Dashboard',
                'permissions' => [
                    'view-billing-dashboard',
                ],
            ],
            // ─────────────────────────────────────────────────────── REPORT
            [
                'name' => 'Report',
                'permissions' => [
                    'view-collection-report',
                    'export-collection-report',
                    'view-debt-report',
                    'export-debt-report',
                ],
            ],
            // ─────────────────────────────────────────────────────── CUSTOMER MANAGEMENT
            [
                'name' => 'Customer Management',
                'permissions' => [
                    'view-customers',
                    'create-customers',
                    'edit-customers',
                    'delete-customers',
                ],
            ],
            // ─────────────────────────────────────────────────────── CONNECTION MANAGEMENT
            [
                'name' => 'Connection Management',
                'permissions' => [
                    'view-connections',
                    'create-connections',
                    'edit-connections',
                    'delete-connections',
                ],
            ],
            // ─────────────────────────────────────────────────────── METER MANAGEMENT
            [
                'name' => 'Meter Management',
                'permissions' => [
                    'view-meters',
                    'create-meters',
                    'edit-meters',
                    'delete-meters',
                ],
            ],
            // ─────────────────────────────────────────────────────── BILLING PERIOD MANAGEMENT
            [
                'name' => 'Billing Period Management',
                'permissions' => [
                    'view-billing-periods',
                    'create-billing-periods',
                    'edit-billing-periods',
                    'delete-billing-periods',
                    'close-billing-periods',
                ],
            ],
            // ─────────────────────────────────────────────────────── METER READING MANAGEMENT
            [
                'name' => 'Meter Reading Management',
                'permissions' => [
                    'view-meter-readings',
                    'create-meter-readings',
                    'edit-meter-readings',
                    'delete-meter-readings',
                ],
            ],
            // ─────────────────────────────────────────────────────── INVOICE MANAGEMENT
            [
                'name' => 'Invoice Management',
                'permissions' => [
                    'view-invoices',
                    'generate-invoices',
                    'delete-invoices',
                ],
            ],
            // ─────────────────────────────────────────────────────── PAYMENT MANAGEMENT
            [
                'name' => 'Payment Management',
                'permissions' => [
                    'view-payments',
                    'create-payments',
                    'reverse-payments',
                ],
            ],
            // ─────────────────────────────────────────────────────── SERVICE REQUEST MANAGEMENT
            [
                'name' => 'Service Request Management',
                'permissions' => [
                    'view-service-requests',
                    'create-service-requests',
                    'edit-service-requests',
                    'delete-service-requests',
                    'update-status-service-requests',
                ],
            ],
            // ─────────────────────────────────────────────────────── ZONE MANAGEMENT
            [
                'name' => 'Branch Management',
                'permissions' => [
                    'view-branches',
                    'create-branches',
                    'edit-branches',
                    'delete-branches',
                ],
            ],
            [
                'name' => 'Zone Management',
                'permissions' => [
                    'view-zones',
                    'create-zones',
                    'edit-zones',
                    'delete-zones',
                ],
            ],
            // ─────────────────────────────────────────────────────── TARIFF MANAGEMENT
            [
                'name' => 'Tariff Management',
                'permissions' => [
                    'view-tariffs',
                    'create-tariffs',
                    'edit-tariffs',
                    'delete-tariffs',
                    'toggle-tariffs',
                ],
            ],
            // ─────────────────────────────────────────────────────── PAYMENT CHANNEL MANAGEMENT
            [
                'name' => 'Payment Channel Management',
                'permissions' => [
                    'view-payment-channels',
                    'create-payment-channels',
                    'edit-payment-channels',
                    'delete-payment-channels',
                    'toggle-payment-channels',
                ],
            ],
            // ─────────────────────────────────────────────────────── CUSTOMER TYPE MANAGEMENT
            [
                'name' => 'Customer Type Management',
                'permissions' => [
                    'view-customer-types',
                    'create-customer-types',
                    'edit-customer-types',
                    'delete-customer-types',
                    'toggle-customer-types',
                ],
            ],
            // ─────────────────────────────────────────────────────── METER SIZE MANAGEMENT
            [
                'name' => 'Meter Size Management',
                'permissions' => [
                    'view-meter-sizes',
                    'create-meter-sizes',
                    'edit-meter-sizes',
                    'delete-meter-sizes',
                    'toggle-meter-sizes',
                ],
            ],
            // ─────────────────────────────────────────────────────── READING TYPE MANAGEMENT
            [
                'name' => 'Reading Type Management',
                'permissions' => [
                    'view-reading-types',
                    'create-reading-types',
                    'edit-reading-types',
                    'delete-reading-types',
                    'toggle-reading-types',
                ],
            ],
            // ─────────────────────────────────────────────────────── REQUEST TYPE MANAGEMENT
            [
                'name' => 'Request Type Management',
                'permissions' => [
                    'view-request-types',
                    'create-request-types',
                    'edit-request-types',
                    'delete-request-types',
                    'toggle-request-types',
                ],
            ],
            // ─────────────────────────────────────────────────────── EMPLOYEE MANAGEMENT
            [
                'name' => 'Employee Management',
                'permissions' => [
                    'view-employees',
                    'create-employees',
                    'edit-employees',
                    'delete-employees',
                    'toggle-employees',
                ],
            ],
            // ─────────────────────────────────────────────────────── COMPANY SETTING
            [
                'name' => 'Company Setting',
                'permissions' => [
                    'view-company-setting',
                    'edit-company-setting',
                ],
            ],
            // ─────────────────────────────────────────────────────── SETTING
            [
                'name' => 'Setting',
                'permissions' => [
                    'view-setting',
                    'view-role-setting',
                    'create-role-setting',
                    'update-role-setting',
                    'toggle-role-setting',
                    'delete-role-setting',
                    'view-permission-setting',
                    'create-permission-setting',
                    'toggle-permission-setting',
                    'delete-permission-setting',
                    'export-permission-setting',
                    'import-permission-setting',
                    'view-module-setting',
                    'create-module-setting',
                    'toggle-module-setting',
                    'delete-module-setting',
                ],
            ],
            // ─────────────────────────────────────────────────────── CONFIG SETTING
            [
                'name' => 'Config Setting',
                'permissions' => [
                    'view-config-setting',
                ],
            ],
        ];

        DB::transaction(function () use ($modules) {
            foreach ($modules as $moduleData) {
                $module = Module::firstOrCreate(
                    ['name' => $moduleData['name']],
                    ['is_active' => true]
                );

                $this->command->info("Module: [{$module->name}]");

                // Only missing permissions are created.
                $added = 0;
                foreach ($moduleData['permissions'] as $permName) {
                    $added += (int) Permission::firstOrCreate(
                        ['name' => $permName],
                        [
                            'module_id' => $module->id,
                            'is_active' => true,
                        ]
                    )->wasRecentlyCreated;
                }

                $this->command->info('  → '.count($moduleData['permissions'])." permission(s), {$added} added.");
            }
        });

        $this->command->info('Done.');
    }
}
