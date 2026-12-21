<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;

class ListDatabaseSchema extends Command
{
    protected $signature = 'app:list-database-schema';

    protected $description = 'List all database tables and their columns';

    public function handle(): int
    {
        $driver = DB::getDriverName();

        switch ($driver) {
            case 'mysql':
                $tables = collect(DB::select('SHOW TABLES'))
                    ->map(fn($table) => array_values((array) $table)[0]);
                break;

            case 'pgsql':
                $tables = collect(DB::select("
                    SELECT table_name
                    FROM information_schema.tables
                    WHERE table_schema = 'public'
                    AND table_type = 'BASE TABLE'
                    ORDER BY table_name
                "))->pluck('table_name');
                break;

            default:
                $this->error("Database driver '{$driver}' is not supported.");
                return self::FAILURE;
        }

        $output = '';

        foreach ($tables as $tableName) {
            $this->info("Table: {$tableName}");

            $output .= "Table: {$tableName}\n";

            foreach (Schema::getColumnListing($tableName) as $column) {
                $this->line("  - {$column}");
                $output .= "  - {$column}\n";
            }

            $this->newLine();
            $output .= "\n";
        }

        $path = storage_path('app/database-schema.txt');

        File::put($path, $output);

        $this->info("Schema exported to: {$path}");

        return self::SUCCESS;
    }
}