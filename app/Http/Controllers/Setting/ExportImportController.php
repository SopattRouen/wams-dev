<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Models\Auth\Config;
use App\Models\ExportConfigSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tymon\JWTAuth\Facades\JWTAuth;

class ExportImportController extends Controller
{
    // ─── AUDIT COLUMNS — never exported ──────────────────────────────────────
    private const AUDIT = ['created_by', 'updated_by', 'deleted_by', 'deleted_at', 'created_at', 'updated_at'];

    // ═════════════════════════════════════════════════════════════════════════
    // EXPORT CONFIG SETTING  CRUD  (admin)
    // ═════════════════════════════════════════════════════════════════════════

    public function index()
    {
        $list = ExportConfigSetting::whereNull('deleted_at')
            ->orderBy('name')
            ->get()
            ->map(fn($c) => $this->format($c));

        return response()->json(['success' => true, 'data' => $list]);
    }

    /** All real DB tables — used to populate the table_name dropdown. */
    public function availableTables()
    {
        return response()->json([
            'success' => true,
            'data'    => $this->getDbTables(),
        ]);
    }

    /** Columns of a specific table — used to populate the field picker. */
    public function tableColumns(Request $request)
    {
        $request->validate(['table' => 'required|string']);
        try {
            $cols = Schema::getColumnListing($request->table);
        } catch (\Throwable) {
            return response()->json(['success' => false, 'message' => 'Table not found.'], 404);
        }
        return response()->json(['success' => true, 'data' => $cols]);
    }

    public function store(Request $request)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'table_name'     => 'required|string|unique:export_config_setting,table_name',
            'table_fields'   => 'nullable|array',
            'table_fields.*' => 'string',
            'is_active'      => 'boolean',
        ]);

        $config = ExportConfigSetting::create([
            ...$data,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return response()->json(['success' => true, 'data' => $this->format($config)], 201);
    }

    public function show(ExportConfigSetting $exportConfigSetting)
    {
        return response()->json(['success' => true, 'data' => $this->format($exportConfigSetting)]);
    }

    public function update(Request $request, ExportConfigSetting $exportConfigSetting)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $data = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'table_name'     => 'sometimes|string|unique:export_config_setting,table_name,' . $exportConfigSetting->id,
            'table_fields'   => 'nullable|array',
            'table_fields.*' => 'string',
            'is_active'      => 'boolean',
        ]);

        $exportConfigSetting->update([...$data, 'updated_by' => $user->id]);

        return response()->json(['success' => true, 'data' => $this->format($exportConfigSetting->fresh())]);
    }

    public function toggle(ExportConfigSetting $exportConfigSetting)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $exportConfigSetting->update([
            'is_active'  => !$exportConfigSetting->is_active,
            'updated_by' => $user->id,
        ]);
        return response()->json(['success' => true, 'data' => $this->format($exportConfigSetting->fresh())]);
    }

    public function destroy(ExportConfigSetting $exportConfigSetting)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $exportConfigSetting->update(['deleted_by' => $user->id]);
        $exportConfigSetting->delete();
        return response()->json(['success' => true]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // EXPORT  (user)
    // ═════════════════════════════════════════════════════════════════════════

    /** Active configs with record counts — drives the export picker UI. */
    public function listExportable()
    {
        $list = ExportConfigSetting::whereNull('deleted_at')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn($c) => [
                'id'           => $c->id,
                'name'         => $c->name,
                'table_name'   => $c->table_name,
                'table_fields' => $c->table_fields ?? [],
                'count'        => $this->rowCount($c->table_name),
            ]);

        return response()->json(['success' => true, 'data' => $list]);
    }

    /** Export selected configs by ID → JSON download. */
    public function export(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:export_config_setting,id',
        ]);

        $configs = ExportConfigSetting::whereIn('id', $request->ids)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $payload = [
            'export_type' => 'dynamic',
            'exported_at' => now()->toIso8601String(),
            'app_version' => config('app.version', '1.0.0'),
            'data'        => [],
        ];

        foreach ($configs as $config) {
            $actualCols = Schema::getColumnListing($config->table_name);
            $wanted     = $config->table_fields ?? [];

            // No fields configured → export everything except audit columns
            $cols = !empty($wanted)
                ? array_values(array_intersect($wanted, $actualCols))
                : array_values(array_diff($actualCols, self::AUDIT));

            if (empty($cols)) continue;

            $hasDeletedAt = in_array('deleted_at', $actualCols);

            $rows = DB::table($config->table_name)
                ->select($cols)
                ->when($hasDeletedAt, fn($q) => $q->whereNull('deleted_at'))
                ->when(in_array('id', $cols), fn($q) => $q->orderBy('id'))
                ->get()
                ->map(fn($r) => (array) $r);

            $payload['data'][$config->table_name] = [
                'name'  => $config->name,
                'count' => $rows->count(),
                'rows'  => $rows,
            ];
        }

        $filename = 'export-' . now()->format('Ymd-His') . '.json';

        return response()->json($payload)
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Content-Type', 'application/json');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:102400',
                'mimetypes:application/json,text/plain,application/octet-stream',
            ],
        ]);

        $content = file_get_contents($request->file('file')->getRealPath());
        $payload = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !isset($payload['data'])) {
            return response()->json(['success' => false, 'message' => 'Invalid export file.'], 422);
        }

        // Load import config from DB (fallback to hardcoded defaults if not set)
        $importConfig = Config::whereIn('key', ['import_excluded_tables', 'import_order'])
            ->get()
            ->keyBy('key');

        $excludedTables = $importConfig->get('import_excluded_tables')?->value ?? [
            'activity_logs',
            'model_logs',
        ];

        $importOrder = $importConfig->get('import_order')?->value ?? [
            'config',
            'language',
            'modules',
            'permissions',
            'roles',
            'users',
            'request_type',
            'request_status',
            'request_status_action',
            'request_status_static_action',
            'request',
            'request_status_log',
            'integration',
            'translation',
            'export_config_setting',
        ];

        $summary = [];
        $now     = now();

        $auditDefaults = [
            'created_by' => 1,
            'updated_by' => 1,
            'deleted_by' => null,
            'deleted_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $data = $payload['data'];
        uksort($data, function ($a, $b) use ($importOrder) {
            $posA = array_search($a, $importOrder);
            $posB = array_search($b, $importOrder);
            $posA = $posA === false ? PHP_INT_MAX : $posA;
            $posB = $posB === false ? PHP_INT_MAX : $posB;
            return $posA <=> $posB;
        });

        DB::beginTransaction();
        try {
            foreach ($data as $tableName => $block) {
                if (in_array($tableName, $excludedTables)) {
                    $summary[$tableName] = [
                        'name'     => $block['name'] ?? $tableName,
                        'inserted' => 0,
                        'skipped'  => count($block['rows'] ?? []),
                        'note'     => 'Skipped: transactional table',
                    ];
                    continue;
                }

                if (!isset($block['rows']) || !is_array($block['rows'])) continue;

                $tableColumns = Schema::getColumnListing($tableName);
                $hasDeletedAt = in_array('deleted_at', $tableColumns);

                $upsertKey = null;
                foreach (['code', 'name', 'key'] as $candidate) {
                    if (in_array($candidate, $tableColumns)) {
                        $upsertKey = $candidate;
                        break;
                    }
                }

                $ins = $skip = 0;

                foreach ($block['rows'] as $row) {
                    $isDuplicate = false;

                    if ($upsertKey && isset($row[$upsertKey])) {
                        $isDuplicate = DB::table($tableName)
                            ->where($upsertKey, $row[$upsertKey])
                            ->when($hasDeletedAt, fn($q) => $q->whereNull('deleted_at'))
                            ->exists();
                    }

                    if (!$isDuplicate && isset($row['id'])) {
                        $isDuplicate = DB::table($tableName)
                            ->where('id', $row['id'])
                            ->exists();
                    }

                    if ($isDuplicate) {
                        $skip++;
                        continue;
                    }

                    foreach ($row as $k => $v) {
                        if (is_array($v)) $row[$k] = json_encode($v);
                    }

                    foreach ($auditDefaults as $field => $default) {
                        if (in_array($field, $tableColumns)) {
                            $row[$field] = $default;
                        }
                    }

                    DB::table($tableName)->insert($row);
                    $ins++;
                }

                $summary[$tableName] = [
                    'name'     => $block['name'] ?? $tableName,
                    'inserted' => $ins,
                    'skipped'  => $skip,
                ];
            }

            DB::commit();

            $importedTables = array_keys(array_filter($summary, fn($s) => ($s['inserted'] ?? 0) > 0));
            foreach ($importedTables as $tableName) {
                try {
                    DB::statement("
                    SELECT setval(
                        pg_get_serial_sequence('{$tableName}', 'id'),
                        COALESCE((SELECT MAX(id) FROM \"{$tableName}\"), 0) + 1,
                        false
                    )
                ");
                } catch (\Throwable $e) {
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Import completed successfully.',
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Import failed: ' . $e->getMessage()], 500);
        }
    }
    // ═════════════════════════════════════════════════════════════════════════
    // HELPERS
    // ═════════════════════════════════════════════════════════════════════════

    private function format(ExportConfigSetting $c): array
    {
        return [
            'id'           => $c->id,
            'name'         => $c->name,
            'table_name'   => $c->table_name,
            'table_fields' => $c->table_fields ?? [],
            'is_active'    => $c->is_active,
            'count'        => $this->rowCount($c->table_name),
            'created_at'   => $c->created_at,
            'updated_at'   => $c->updated_at,
        ];
    }

    private function rowCount(string $table): int
    {
        try {
            $cols = Schema::getColumnListing($table);
            return DB::table($table)
                ->when(in_array('deleted_at', $cols), fn($q) => $q->whereNull('deleted_at'))
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function getDbTables(): array
    {
        try {
            // PostgreSQL
            $rows = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
            return array_map(fn($r) => $r->tablename, $rows);
        } catch (\Throwable) {
            try {
                // MySQL fallback
                $rows = DB::select('SHOW TABLES');
                return array_map(fn($r) => array_values((array)$r)[0], $rows);
            } catch (\Throwable) {
                return [];
            }
        }
    }
}
