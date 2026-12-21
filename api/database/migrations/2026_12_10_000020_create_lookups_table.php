<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Small lists managed in Master data (customer types, meter sizes).
// customers/tariffs.customer_type were fixed enums: their CHECK constraints
// are dropped so new types can be added from the screen.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lookups', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('group', 40);                 // customer_type, meter_size
            $table->string('code', 40);
            $table->string('name_kh', 100);
            $table->string('name_en', 100)->nullable();
            $table->string('color', 20)->nullable();     // chip colour
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['group', 'code']);
        });

        DB::statement('ALTER TABLE customers DROP CONSTRAINT IF EXISTS customers_customer_type_check');
        DB::statement('ALTER TABLE tariffs DROP CONSTRAINT IF EXISTS tariffs_customer_type_check');

        $now = now();
        $rows = [];
        foreach ([
            ['residential', 'លំនៅដ្ឋាន', 'Residential', 'primary'],
            ['commercial', 'អាជីវកម្ម', 'Commercial', 'info'],
            ['industrial', 'ឧស្សាហកម្ម', 'Industrial', 'warning'],
            ['government', 'រដ្ឋ', 'Government', 'secondary'],
        ] as $i => [$code, $kh, $en, $color]) {
            $rows[] = ['group' => 'customer_type', 'code' => $code, 'name_kh' => $kh, 'name_en' => $en, 'color' => $color, 'sort_order' => $i + 1];
        }

        // Standard sizes plus any already in use.
        $sizes = collect(['13mm', '15mm', '20mm', '25mm', '32mm', '40mm', '50mm'])
            ->merge(DB::table('meters')->whereNotNull('meter_size')->distinct()->pluck('meter_size'))
            ->map(fn ($s) => trim($s))->filter()
            ->unique(fn ($s) => strtolower(preg_replace('/\s+/', '', $s)))
            ->sortBy(fn ($s) => (int) $s)->values();
        foreach ($sizes as $i => $size) {
            $rows[] = ['group' => 'meter_size', 'code' => $size, 'name_kh' => $size, 'name_en' => $size, 'color' => null, 'sort_order' => $i + 1];
        }

        DB::table('lookups')->insert(array_map(fn ($r) => $r + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now], $rows));
    }

    public function down(): void
    {
        Schema::dropIfExists('lookups');
    }
};
