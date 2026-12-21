<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The account that received a payment, taken from the login (not chosen in the form).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('entered_by')->nullable()->after('received_by')->constrained('users')->nullOnDelete();
        });

        // Existing payments: the account of the employee who received them, when there is one.
        DB::statement('update payments p set entered_by = e.user_id
            from employees e where e.id = p.received_by and e.user_id is not null');
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entered_by');
        });
    }
};
