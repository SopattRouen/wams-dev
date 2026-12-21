<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A branch can have its own days to pay and invoice footer notes; empty =
// the company's (Master data → Company Information).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedSmallInteger('due_days')->nullable()->after('receipt_prefix');
            $table->text('invoice_notes_kh')->nullable()->after('due_days');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['due_days', 'invoice_notes_kh']);
        });
    }
};
