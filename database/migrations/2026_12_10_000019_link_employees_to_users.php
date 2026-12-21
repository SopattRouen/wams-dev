<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// An employee signs in with a user account: employees.user_id links the two
// (StaffAccount keeps them in step). Existing pairs are linked by username.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('branch_id')->constrained('users')->nullOnDelete();
        });

        DB::statement("
            update employees e set user_id = u.id
            from users u
            where e.user_id is null and lower(u.email) = lower(e.username)
              and not exists (select 1 from employees x where x.user_id = u.id)
        ");
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
