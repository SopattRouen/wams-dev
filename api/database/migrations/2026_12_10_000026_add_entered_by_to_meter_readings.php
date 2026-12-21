<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The account that entered a reading, taken from the login (not chosen in the form).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            $table->foreignId('entered_by')->nullable()->after('read_by')->constrained('users')->nullOnDelete();
        });

        // Existing readings: the account of the employee who read them, when there is one.
        DB::statement('update meter_readings mr set entered_by = e.user_id
            from employees e where e.id = mr.read_by and e.user_id is not null');
    }

    public function down(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entered_by');
        });
    }
};
