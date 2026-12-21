<?php

namespace Database\Seeders;

use App\Models\Master\Branch;
use App\Models\Master\Employee;
use App\Models\Master\Zone;
use Illuminate\Database\Seeder;

// Needs ZoneSeeder.
// Logins (password123): emp004 meter reader, emp005 cashier, emp006 manager, emp007 admin.
class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $branchId = Branch::where('code', 'MAIN')->value('id');
        $zoneId = Zone::where('code', 'DI')->value('id');

        Employee::firstOrCreate(['employee_code' => 'EMP-004'], [
            'branch_id' => $branchId,
            'full_name' => 'ហេង សុខា',
            'role'      => 'meter_reader',
            'phone'     => '012333333',
            'zone_id'   => $zoneId,
            'username'  => 'emp004',
            'password'  => 'password123',
            'is_active' => true,
        ]);

        // "Received by" on payments lists cashiers, managers and admins.
        Employee::firstOrCreate(['employee_code' => 'EMP-005'], [
            'branch_id' => $branchId,
            'full_name' => 'សុខ ស្រីមុំ',
            'role'      => 'cashier',
            'phone'     => '012444444',
            'username'  => 'emp005',
            'password'  => 'password123',
            'is_active' => true,
        ]);

        Employee::firstOrCreate(['employee_code' => 'EMP-006'], [
            'branch_id' => $branchId,
            'full_name' => 'លី វិចិត្រ',
            'role'      => 'manager',
            'phone'     => '012555555',
            'username'  => 'emp006',
            'password'  => 'password123',
            'is_active' => true,
        ]);

        Employee::firstOrCreate(['employee_code' => 'EMP-007'], [
            'branch_id' => $branchId,
            'full_name' => 'ម៉ៅ ចាន់ថា',
            'role'      => 'admin',
            'phone'     => '012666666',
            'username'  => 'emp007',
            'password'  => 'password123',
            'is_active' => true,
        ]);
    }
}
