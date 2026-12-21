<?php

namespace Database\Seeders;

use App\Models\Customer\Connection;
use App\Models\Master\Employee;
use App\Models\Service\ServiceRequest;
use Illuminate\Database\Seeder;

// Needs ConnectionSeeder and EmployeeSeeder.
class ServiceRequestSeeder extends Seeder
{
    public function run(): void
    {
        $connection = Connection::where('location_code', 'DI-0227')->first();

        ServiceRequest::firstOrCreate(['ticket_number' => 'SR2611-0001'], [
            'customer_id'   => $connection?->customer_id,
            'connection_id' => $connection?->id,
            'request_type'  => 'leak',
            'description'   => 'ទុយោបែកនៅមុខផ្ទះ',
            'status'        => 'open',
            'assigned_to'   => Employee::where('employee_code', 'EMP-004')->value('id'),
        ]);
    }
}
