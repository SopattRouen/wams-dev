<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Cambodia's address list (province → district → commune → village), loaded
// from database/seeders/data/address/*.json, and picked from selects
// everywhere an address is entered. House number and street stay free text.
//
// Customers, connections, branches and the company keep their name columns
// (village, commune…, address_kh) as a copy of the picked names: lists,
// search and print read those; the *_id columns are the source (see the
// HasAddress trait).
return new class extends Migration
{
    private const OWNERS = ['customers', 'connections', 'branches', 'company_settings'];

    public function up(): void
    {
        //:::::::::::::::::::::::::::::::::::: THE LIST
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('type', 20);                 // ខេត្ត / រាជធានី
            $table->string('name_kh', 100);
            $table->string('name_en', 100)->nullable();
        });
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('province_id')->constrained('provinces')->cascadeOnDelete();
            $table->string('code', 10)->unique();
            $table->string('type', 20);                 // ស្រុក / ក្រុង / ខណ្ឌ
            $table->string('name_kh', 100);
            $table->string('name_en', 100)->nullable();
        });
        Schema::create('communes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
            $table->string('code', 10)->unique();
            $table->string('type', 20);                 // ឃុំ / សង្កាត់
            $table->string('name_kh', 100);
            $table->string('name_en', 100)->nullable();
        });
        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commune_id')->constrained('communes')->cascadeOnDelete();
            $table->string('code', 10)->unique();
            $table->string('type', 20);                 // ភូមិ
            $table->string('name_kh', 100);
            $table->string('name_en', 100)->nullable();
        });

        $this->load('provinces', function ($r) {
            // Phnom Penh is the capital (រាជធានី), not a province; its name
            // carried the word in the source data.
            if (($r['name_en'] ?? '') === 'Phnom Penh') {
                return ['type' => 'រាជធានី', 'name_kh' => 'ភ្នំពេញ'];
            }

            return [];
        });
        $this->load('districts', fn () => [], ['province_id']);
        $this->load('communes', fn () => [], ['district_id']);
        $this->load('villages', fn () => [], ['commune_id']);

        //:::::::::::::::::::::::::::::::::::: WHO HAS AN ADDRESS
        foreach (self::OWNERS as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->string('house_no', 50)->nullable();     // ផ្ទះលេខ
                $table->string('street', 100)->nullable();      // ផ្លូវ
                $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
                $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
                $table->foreignId('commune_id')->nullable()->constrained('communes')->nullOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                // The full address as one line (print, lists).
                if (! Schema::hasColumn($name, 'address_kh')) {
                    $table->text('address_kh')->nullable();
                }
                // Names of the picked places, for lists and search.
                foreach (['village', 'commune', 'district', 'province'] as $col) {
                    if (! Schema::hasColumn($name, $col) && in_array($name, ['customers', 'connections'], true)) {
                        $table->string($col, 100)->nullable();
                    }
                }
            });
        }

        //:::::::::::::::::::::::::::::::::::: MATCH TODAY'S TEXT
        // Customers (and connections) typed their village… as text: find the
        // place by name, from the province down, when it is unambiguous.
        foreach (['customers', 'connections'] as $name) {
            foreach (DB::table($name)->whereNotNull('village')->orWhereNotNull('commune')->get() as $row) {
                $ids = $this->match($row);
                if ($ids) {
                    DB::table($name)->where('id', $row->id)->update($ids);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::OWNERS as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                foreach (['village_id', 'commune_id', 'district_id', 'province_id'] as $fk) {
                    $table->dropConstrainedForeignId($fk);
                }
                $table->dropColumn(['house_no', 'street']);
                if (in_array($name, ['customers', 'connections'], true)) {
                    $table->dropColumn('address_kh');
                }
                if ($name === 'connections') {
                    $table->dropColumn(['district', 'province']);
                }
            });
        }
        Schema::dropIfExists('villages');
        Schema::dropIfExists('communes');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('provinces');
    }

    // Insert one JSON file in chunks, keeping the source ids.
    private function load(string $table, callable $fix, array $parents = []): void
    {
        $rows = json_decode(file_get_contents(database_path("seeders/data/address/{$table}.json")), true);
        $rows = array_map(fn ($r) => array_merge(
            ['id' => $r['id'], 'code' => $r['code'], 'type' => $r['type'], 'name_kh' => trim($r['name_kh']), 'name_en' => $r['name_en'] ? trim($r['name_en']) : null],
            array_intersect_key($r, array_flip($parents)),
            $fix($r),
        ), $rows);

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table($table)->insert($chunk);
        }
        // Keep the id sequence after the imported ids (PostgreSQL).
        DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), (SELECT MAX(id) FROM {$table}))");
    }

    private function match(object $row): array
    {
        $one = function ($query) {
            $ids = $query->limit(2)->pluck('id');

            return $ids->count() === 1 ? $ids->first() : null;
        };

        $province = !empty($row->province ?? null) ? $one(DB::table('provinces')->where('name_kh', trim($row->province))) : null;
        $district = !empty($row->district ?? null)
            ? $one(DB::table('districts')->where('name_kh', trim($row->district))->when($province, fn ($q) => $q->where('province_id', $province)))
            : null;
        $commune = !empty($row->commune)
            ? $one(DB::table('communes')->where('name_kh', trim($row->commune))->when($district, fn ($q) => $q->where('district_id', $district)))
            : null;
        $village = $commune && !empty($row->village)
            ? $one(DB::table('villages')->where('name_kh', trim($row->village))->where('commune_id', $commune))
            : null;

        // Fill the parents of what was found.
        if ($commune && !$district) {
            $district = DB::table('communes')->where('id', $commune)->value('district_id');
        }
        if ($district && !$province) {
            $province = DB::table('districts')->where('id', $district)->value('province_id');
        }

        return array_filter([
            'province_id' => $province,
            'district_id' => $district,
            'commune_id'  => $commune,
            'village_id'  => $village,
        ]);
    }
};
