<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// An employee can work several zones. employees.zone_id stays as the first
// one (older code still reads it); the full list lives here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_zone', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'zone_id']);
        });

        DB::statement("
            insert into employee_zone (employee_id, zone_id, created_at, updated_at)
            select id, zone_id, now(), now() from employees where zone_id is not null
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_zone');
    }
};
