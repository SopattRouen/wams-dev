<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Models\Auth\Config;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class ConfigController extends Controller
{
    // ─────────────────────────────────────────────────────────── GET

    // No login needed (the login page uses it): app_config only — never
    // root_user or the import settings.
    public function publicSetting()
    {
        return [
            'data' => [
                'app_config' => Config::where('key', 'app_config')->value('value'),
            ],
        ];
    }

    public function globalSetting()
    {
        $keys = [
            'app_config',
            'datetime_format',
            'font',
            'root_user',
            'import_excluded_tables',
            'import_order',
        ];

        $configs = Config::whereIn('key', $keys)->get()->keyBy('key');

        return [
            'data' => $configs->isNotEmpty()
                ? $configs->mapWithKeys(fn ($config) => [$config->key => $config->value])->toArray()
                : [],
        ];
    }

    // ─────────────────────────────────────────────────────────── UPDATE

    public function updateApp(Request $request)
    {
        try {
            $validated = $request->validate([
                'app_name' => 'required|string|max:255',
                'layout' => 'required|in:vertical,horizontal',
                'skin' => 'required|in:default,bordered',
            ]);

            Config::updateOrCreate(
                ['key' => 'app_config'],
                [
                    'value' => $validated,
                    'description' => 'General configuration for the application',
                ]
            );

            return response()->json(['message' => 'Config updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }

    public function updateDatetimeFormat(Request $request)
    {
        try {
            $validated = $request->validate([
                'active' => 'required|integer',
            ]);

            DB::transaction(function () use ($validated) {
                DB::table('config')->where('key', 'datetime_format')->delete();

                DB::table('config')->insert([
                    'key' => 'datetime_format',
                    'value' => json_encode([
                        'formats' => [
                            ['id' => 1, 'format' => 'dd-mmm-yyyy HH:MM'],
                            ['id' => 2, 'format' => 'dd/mmm/yyyy HH:MM'],
                            ['id' => 3, 'format' => 'yyyy-mmm-dd HH:MM'],
                        ],
                        'active' => $validated['active'],
                    ]),
                    'description' => 'Supported datetime formats and active selection',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return response()->json(['message' => 'Datetime format updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }

    public function updateFont(Request $request)
    {
        try {
            $validated = $request->validate([
                'active' => 'required|integer',
            ]);

            DB::transaction(function () use ($validated) {
                DB::table('config')->where('key', 'font')->delete();

                DB::table('config')->insert([
                    'key' => 'font',
                    'value' => json_encode([
                        'fonts' => [
                            ['id' => 1, 'name' => 'Siemreap'],
                            ['id' => 2, 'name' => 'Noto Sans Khmer'],
                            ['id' => 3, 'name' => 'Hanuman'],
                            ['id' => 4, 'name' => 'Suwannaphum'],
                            ['id' => 5, 'name' => 'Nokora'],
                            ['id' => 6, 'name' => 'Kantumruy Pro'],
                        ],
                        'active' => $validated['active'],
                    ]),
                    'description' => 'Supported fonts and active selection',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return response()->json(['message' => 'Font updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }

    public function updateRootUserConfig(Request $request)
    {
        try {
            $validated = $request->validate([
                'username' => 'nullable|string|max:255|exists:users,email',
            ]);

            Config::updateOrCreate(
                ['key' => 'root_user'],
                [
                    'value' => $validated,
                    'description' => 'Root user configuration for system access.',
                ]
            );

            return response()->json(['message' => 'Root user config updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }

    // ── UPDATE excluded tables
    public function updateImportExcludedTables(Request $request)
    {
        try {
            $validated = $request->validate([
                'tables' => 'required|array|min:1',
                'tables.*' => 'required|string|max:100',
            ]);

            Config::updateOrCreate(
                ['key' => 'import_excluded_tables'],
                [
                    'value' => $validated['tables'],
                    'description' => 'Transactional tables to skip during import.',
                ]
            );

            return response()->json(['message' => 'Import excluded tables updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }

    // ── UPDATE import order
    public function updateImportOrder(Request $request)
    {
        try {
            $validated = $request->validate([
                'tables' => 'required|array|min:1',
                'tables.*' => 'required|string|max:100',
            ]);

            Config::updateOrCreate(
                ['key' => 'import_order'],
                [
                    'value' => $validated['tables'],
                    'description' => 'Ordered list of tables for import (parent before child).',
                ]
            );

            return response()->json(['message' => 'Import order updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }
}
