<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Each branch has its own billing periods (own dates, closed on its own):
// one period per branch and month. Existing periods go to the branch whose
// readings / invoices they hold, else the first branch.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_periods', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('uuid')->constrained('branches')->restrictOnDelete();
        });

        DB::statement("
            update billing_periods bp set branch_id = coalesce(
                (select z.branch_id from meter_readings r
                    join meters m on m.id = r.meter_id
                    join connections c on c.id = m.connection_id
                    join zones z on z.id = c.zone_id
                  where r.billing_period_id = bp.id and z.branch_id is not null
                  group by z.branch_id order by count(*) desc limit 1),
                (select i.branch_id from invoices i
                  where i.billing_period_id = bp.id and i.branch_id is not null
                  group by i.branch_id order by count(*) desc limit 1),
                (select min(id) from branches)
            )
        ");

        Schema::table('billing_periods', function (Blueprint $table) {
            $table->dropUnique(['year', 'month']);
            $table->unique(['branch_id', 'year', 'month']);
        });

        if (DB::table('billing_periods')->whereNull('branch_id')->doesntExist()) {
            DB::statement('alter table billing_periods alter column branch_id set not null');
        }
    }

    public function down(): void
    {
        Schema::table('billing_periods', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'year', 'month']);
            $table->dropConstrainedForeignId('branch_id');
            $table->unique(['year', 'month']);
        });
    }
};
