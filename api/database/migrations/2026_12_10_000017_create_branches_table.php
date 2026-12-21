<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Branches of the one company. Each has its own address / phones on the
// printed invoice and receipt, and its own invoice / receipt numbering.
// Records belong to a branch: zones (and so connections, meters, readings),
// employees, users, customers, invoices, payments and service requests.
// Existing data moves into a first branch made from the company settings.
return new class extends Migration
{
    private const TABLES = ['zones', 'employees', 'users', 'customers', 'invoices', 'payments', 'service_requests'];

    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('code', 20)->unique();
            $table->string('name_kh', 200);
            $table->string('name_en', 200)->nullable();
            $table->text('address_kh')->nullable();
            $table->string('phones', 200)->nullable();
            $table->string('invoice_prefix', 10)->unique();   // INV → INV2612-000001
            $table->string('receipt_prefix', 10)->unique();   // RC  → RC261210-0001
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->restrictOnDelete();
                $table->index('branch_id');
            });
        }

        // The first branch: today's station, keeping today's numbering.
        $company = DB::table('company_settings')->first();
        $branchId = DB::table('branches')->insertGetId([
            'code'           => 'MAIN',
            'name_kh'        => $company->name_kh ?? 'សាខាកណ្តាល',
            'name_en'        => $company->name_en ?? 'Main Branch',
            'address_kh'     => $company->address_kh ?? null,
            'phones'         => $company->phones ?? null,
            'invoice_prefix' => ($company->invoice_prefix ?? null) ?: 'INV',
            'receipt_prefix' => 'RC',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        foreach (self::TABLES as $name) {
            if ($name !== 'users') {
                DB::table($name)->update(['branch_id' => $branchId]);
            }
        }
        // Users stay without a branch (= all branches) until one is set.
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('branch_id');
            });
        }
        Schema::dropIfExists('branches');
    }
};
