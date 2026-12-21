<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Auth\Module;
use App\Models\Auth\Permission;
use App\Models\Auth\PermissionRole;
use App\Models\Auth\Role;
use App\Models\Integration;
use App\Models\Language;
use App\Models\ModelLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class SettingController extends Controller
{
    // API INTEGRATE ==========================================
    public function indexIntegration(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'       => 'integer|min:1|max:100',
            'keyword'        => 'nullable|string|max:255',
            'sort_direction' => 'in:asc,desc',
            'is_active'      => 'nullable|in:0,1',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: VALIDATE FILTER
        $perPage       = $validated['per_page'] ?? 10;
        $keyword       = $validated['keyword'] ?? null;
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $isActive      = $validated['is_active'] ?? null;

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Integration::query();

        //:::::::::::::::::::::::::::::::::::::::::: SEARCH
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'ilike', "%{$keyword}%")
                    ->orWhere('api_key', 'ilike', "%{$keyword}%");
            });
        }

        //:::::::::::::::::::::::::::::::::::::::::: FILTER
        if (!is_null($isActive)) {
            $query->where('is_active', $isActive);
        }

        //:::::::::::::::::::::::::::::::::::::::::: SORT
        $query->with(['createdBy:id,name', 'updatedBy:id,name'])
            ->orderBy('created_at', $sortDirection);

        //:::::::::::::::::::::::::::::::::::::::::: PAGINATION
        $data = $query->paginate($perPage);

        //:::::::::::::::::::::::::::::::::::::::::: RESPONSE
        return response()->json([
            'data' => $data->items(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
                'last_page'    => $data->lastPage(),
            ],
        ], 200);
    }

    public function createIntegration(Request $request)
    {
        try {
            $user = JWTAuth::user();

            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'        => 'required|string|min:1|max:100',
                'permissions' => 'nullable|array',
                'permissions.*' => 'string',
                'allowed_ips' => 'nullable|array',
                'allowed_ips.*' => 'ip',
                'rate_limit'  => 'nullable|integer|min:1|max:100000',
                'expires_at'  => 'nullable|date|after:now',
                'is_active'   => 'nullable|boolean',
            ]);

            //:::::::::::::::::::::::::::::::::::::::::: GENERATE API KEY & SECRET
            $apiKey = 'int_' . bin2hex(random_bytes(24));
            $secret = bin2hex(random_bytes(32));

            //:::::::::::::::::::::::::::::::::::::::::: CREATE
            $integration = Integration::create([
                'name'        => $validated['name'],
                'api_key'     => $apiKey,
                'secret'      => $secret,
                'permissions' => $validated['permissions'] ?? [],
                'allowed_ips' => $validated['allowed_ips'] ?? null,
                'rate_limit'  => $validated['rate_limit'] ?? 1000,
                'expires_at'  => $validated['expires_at'] ?? null,
                'is_active'   => $validated['is_active'] ?? true,
                'created_by'  => $user->id,
            ]);

            DB::commit();

            //:::::::::::::::::::::::::::::::::::::::::: RESPONSE (return secret once only)
            return response()->json([
                'success' => true,
                'message' => 'Integration created successfully',
                'data'    => [
                    'id'      => $integration->id,
                    'name'    => $integration->name,
                    'api_key' => $integration->api_key,
                    'secret'  => $secret, // shown once only
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'error'   => 'Failed to create integration',
            ], 500);
        }
    }

    public function updateIntegration(Request $request, Integration $integration)
    {
        try {
            $user = JWTAuth::user();

            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'          => 'required|string|min:1|max:100',
                'permissions'   => 'nullable|array',
                'permissions.*' => 'string',
                'allowed_ips'   => 'nullable|array',
                'allowed_ips.*' => 'ip',
                'rate_limit'    => 'nullable|integer|min:1|max:100000',
                'expires_at'    => 'nullable|date|after:now',
                'is_active'     => 'nullable|boolean',
            ]);

            //:::::::::::::::::::::::::::::::::::::::::: UPDATE
            $integration->update([
                'name'        => $validated['name'],
                'permissions' => $validated['permissions'] ?? $integration->permissions,
                'allowed_ips' => $validated['allowed_ips'] ?? $integration->allowed_ips,
                'rate_limit'  => $validated['rate_limit'] ?? $integration->rate_limit,
                'expires_at'  => $validated['expires_at'] ?? $integration->expires_at,
                'is_active'   => $validated['is_active'] ?? $integration->is_active,
                'updated_by'  => $user->id,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Integration updated successfully',
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'error'   => 'Failed to update integration',
            ], 500);
        }
    }

    public function regenerateIntegrationKey(Integration $integration)
    {
        try {
            $user = JWTAuth::user();

            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::::::::: REGENERATE
            $newApiKey = 'int_' . bin2hex(random_bytes(24));
            $newSecret = bin2hex(random_bytes(32));

            $integration->update([
                'api_key'    => $newApiKey,
                'secret'     => $newSecret,
                'updated_by' => $user->id,
            ]);

            DB::commit();

            //:::::::::::::::::::::::::::::::::::::::::: RESPONSE (return new keys once only)
            return response()->json([
                'success' => true,
                'message' => 'API key regenerated successfully',
                'data'    => [
                    'api_key' => $newApiKey,
                    'secret'  => $newSecret,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'error'   => 'Failed to regenerate API key',
            ], 500);
        }
    }

    public function deleteIntegration(Integration $integration)
    {
        try {
            $user = JWTAuth::user();

            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::::::::: SOFT DELETE
            $integration->update([
                'is_active'  => false,
                'deleted_by' => $user->id,
            ]);

            $integration->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Integration deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'error'   => 'Failed to delete integration',
            ], 500);
        }
    }
    // API INTEGRATE ==========================================

    // ✅ NEW — pulls from database
    public function getTranslate()
    {
        $languages = Language::where('is_active', true)
            ->with(['translations' => function ($query) {
                $query->where('is_active', true);
            }])
            ->get();

        $data = [];

        foreach ($languages as $language) {
            $data[$language->code] = [
                'title' => $language->title,
                'flag'  => $language->flag,
                'data'  => $language->translations->pluck('value', 'key')->toArray(),
            ];
        }

        return response()->json([
            'data' => $data,
        ]);
    }

    public function getRoleWithPermission()
    {
        $roles = Role::with(['permissions:id'])->select(['id', 'name'])->get();

        $data = $roles->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permission_ids' => $role->permissions->pluck('id')->toArray(),
            ];
        });

        return response()->json(['data' => $data], 200);
    }

    public function createPermission(Request $request, Module $module)
    {
        try {
            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'permissions' => 'required|array|min:1',
                'permissions.*.name' => 'required|string|min:1|max:100',
            ]);

            DB::beginTransaction();

            foreach ($validated['permissions'] as $perm) {
                Permission::create([
                    'name' => $perm['name'],
                    'module_id' => $module->id,
                ]);
            }

            DB::commit();

            return response()->json(['message' => 'Permissions created successfully']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json([
                'error' => 'Failed to create permissions'
            ], 500);
        }
    }

    public function createModule(Request $request)
    {
        try {
            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'              => 'required|string|min:1|max:150',
            ]);

            //:::::::::::::::::::::::::::::::::::: CREATE
            Module::create([
                'name'          => $validated['name'],
            ]);

            return response()->json(['message' => 'Created successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create'
                ],
                500
            );
        }
    }

    public function listRole(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'is_active'         => 'nullable|in:0,1',
            'with'              => 'nullable|string|in:module,permission',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: VALIDATE FILTER
        $perPage        = $validated['per_page'] ?? 10;
        $keyword        = $validated['keyword'] ?? null;
        $sortDirection  = $validated['sort_direction'] ?? 'desc';
        $isActive       = $validated['is_active'] ?? null;
        $with           = $validated['with'] ?? null;

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $rolesQuery = Role::query();

        //:::::::::::::::::::::::::::::::::::::::::: EAGER LOADING
        if ($with === 'module') {
            $rolesQuery->with([
                'permissions:id,name,module_id',
                'permissions.module:id,name'
            ])->select(['id', 'name', 'is_active', 'created_at']);
        } elseif ($with === 'permission') {
            $rolesQuery->with(['permissions:id,name'])
                ->select(['id', 'name', 'is_active', 'created_at']);
        } else {
            $rolesQuery->select(['id', 'name', 'is_active', 'created_at']);
        }

        //:::::::::::::::::::::::::::::::::::::::::: SEARCH
        if ($keyword) {
            $rolesQuery->where(function ($query) use ($keyword) {
                $query->where('name', 'ilike', "%{$keyword}%");
            });
        }

        //:::::::::::::::::::::::::::::::::::::::::: FILTER
        if (!is_null($isActive)) {
            $rolesQuery->where('is_active', $isActive);
        }

        //:::::::::::::::::::::::::::::::::::::::::: SORT
        $rolesQuery->orderBy('created_at', $sortDirection);

        //:::::::::::::::::::::::::::::::::::::::::: PAGINATION
        $roles = $rolesQuery->paginate($perPage);

        //:::::::::::::::::::::::::::::::::::::::::: RESPONSE
        return response()->json([
            'data' => $roles->items(),
            'meta' => [
                'current_page' => $roles->currentPage(),
                'per_page' => $roles->perPage(),
                'total' => $roles->total(),
                'last_page' => $roles->lastPage(),
            ],
        ], 200);
    }

    public function createRole(Request $request)
    {
        try {

            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'              => 'required|string|min:1|max:100',
                'permission_id'     => 'required|array|min:1',
                'permission_id.*'   => 'integer|exists:permissions,id',
            ]);

            //:::::::::::::::::::::::::::::::::::: CREATE ROLE
            $newRole = Role::create([
                'name'          => $validated['name'],
            ]);

            //:::::::::::::::::::::::::::::::::::: CREATE ROLE PERMISSION
            foreach ($validated['permission_id'] as $permissionId) {
                PermissionRole::create([
                    'permission_id'     => $permissionId,
                    'role_id'           => $newRole->id,
                ]);
            }

            DB::commit();

            return response()->json(['message' => 'Created successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create' . $e
                ],
                500
            );
        }
    }

    public function deleteRole(Role $role)
    {
        try {

            DB::beginTransaction();
            $role->delete();

            DB::commit();

            return response()->json(['message' => 'Deleted successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create'
                ],
                500
            );
        }
    }

    public function toggleRole(Role $role)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            $role->update([
                'is_active'  => !$role->is_active
            ]);
            return response()->json(['message' => 'Updated successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create'
                ],
                500
            );
        }
    }

    public function updateRole(Request $request, Role $role)
    {
        try {
            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'              => 'required|string|min:1|max:100',
                'permission_id'     => 'required|array|min:1',
                'permission_id.*'   => 'integer|exists:permissions,id',
            ]);

            //:::::::::::::::::::::::::::::::::::: UPDATE ROLE NAME
            $role->update([
                'name' => $validated['name'],
            ]);

            //:::::::::::::::::::::::::::::::::::: SYNC PERMISSIONS
            // Remove old and attach new permissions
            $role->permissions()->sync($validated['permission_id']);

            DB::commit();

            return response()->json(['message' => 'Updated successfully']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json([
                'error' => 'Failed to update'
            ], 500);
        }
    }

    public function getRoleById(Role $role)
    {
        $role->load('permissions');

        return response()->json([
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'is_active' => $role->is_active,
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at,
                'permission_ids' => $role->permissions->pluck('id'),
            ]
        ], 200);
    }

    public function listPermission()
    {
        $permissions =  Permission::with(['module:id,name'])
            ->select(['id', 'name', 'is_active', 'module_id'])
            ->get();

        return response()->json([
            'data' => $permissions
        ], 200);
    }

    public function togglePermission(Permission $permission)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            $permission->update([
                'is_active'  => !$permission->is_active
            ]);
            return response()->json(['message' => 'Updated successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create'
                ],
                500
            );
        }
    }

    public function deletePermission(Permission $permission)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            $permission->delete();
            return response()->json(['message' => 'Deleted successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create'
                ],
                500
            );
        }
    }

    public function listModule()
    {
        $modules = Module::select(['id', 'name', 'is_active'])
            ->with(['permissions:id,name,is_active,module_id'])
            ->orderBy('id', 'desc') // ✅ Correct query builder usage
            ->get();

        return response()->json([
            'data' => $modules
        ], 200);
    }

    public function toggleModule(Module $module)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            $module->update([
                'is_active'  => !$module->is_active
            ]);
            return response()->json(['message' => 'Updated successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to create'
                ],
                500
            );
        }
    }

    public function deleteModule(Module $module)
    {
        try {
            //:::::::::::::::::::::::::::::::::::: delete all related permissions
            $module->permissions()->delete();

            //:::::::::::::::::::::::::::::::::::: delete the module
            $module->delete();

            return response()->json(['message' => 'Deleted successfully']);
        } catch (ValidationException $e) {
            return response()->json(
                [
                    'success' => false,
                    'errors' => $e->errors()
                ],
                422
            );
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to delete'
                ],
                500
            );
        }
    }

    // ─── EXPORT ───

    public function export()
    {
        $modules = Module::with(['permissions:id,name,is_active,module_id'])->get();

        $rows = [];

        foreach ($modules as $module) {
            if ($module->permissions->isEmpty()) {
                $rows[] = [
                    'module_name'       => $module->name,
                    'module_is_active'  => $module->is_active,
                    'permission_name'   => null,
                    'permission_active' => null,
                ];
            } else {
                foreach ($module->permissions as $permission) {
                    $rows[] = [
                        'module_name'       => $module->name,
                        'module_is_active'  => $module->is_active,
                        'permission_name'   => $permission->name,
                        'permission_active' => $permission->is_active,
                    ];
                }
            }
        }

        $headers = ['Module Name', 'Module Active', 'Permission Name', 'Permission Active'];

        $callback = function () use ($rows, $headers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($rows as $row) {
                fputcsv($file, [
                    $row['module_name'],
                    $row['module_is_active'] ? 'Yes' : 'No',
                    $row['permission_name'] ?? '',
                    isset($row['permission_active']) ? ($row['permission_active'] ? 'Yes' : 'No') : '',
                ]);
            }
            fclose($file);
        };

        return response()->streamDownload($callback, 'modules_permissions.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    // ─── IMPORT ───

    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $file = $request->file('file');
        $rows = array_map('str_getcsv', file($file->getRealPath()));
        $header = array_shift($rows);

        if (count($header) < 4) {
            return response()->json([
                'message' => 'Invalid file format. Expected 4 columns.'
            ], 422);
        }

        $created  = ['modules' => 0, 'permissions' => 0];
        $updated  = ['modules' => 0, 'permissions' => 0];
        $skipped  = 0;
        $errors   = [];

        DB::beginTransaction();

        try {
            foreach ($rows as $index => $row) {
                $lineNumber = $index + 2; // +2 for header + zero-index

                if (count($row) < 4) {
                    $errors[] = "Row {$lineNumber}: insufficient columns, skipped.";
                    $skipped++;
                    continue;
                }

                [$moduleName, $moduleActive, $permissionName, $permissionActive] = $row;

                $moduleName = trim($moduleName);
                if (empty($moduleName)) {
                    $errors[] = "Row {$lineNumber}: module name is empty, skipped.";
                    $skipped++;
                    continue;
                }

                // Upsert module
                $module = Module::where('name', $moduleName)->first();

                if ($module) {
                    $module->update([
                        'is_active' => $this->parseBool($moduleActive),
                    ]);
                    $updated['modules']++;
                } else {
                    $module = Module::create([
                        'name'      => $moduleName,
                        'is_active' => $this->parseBool($moduleActive),
                    ]);
                    $created['modules']++;
                }

                // Upsert permission (if provided)
                $permissionName = trim($permissionName);
                if (!empty($permissionName)) {
                    $permission = Permission::where('name', $permissionName)
                        ->where('module_id', $module->id)
                        ->first();

                    if ($permission) {
                        $permission->update([
                            'is_active' => $this->parseBool($permissionActive),
                        ]);
                        $updated['permissions']++;
                    } else {
                        Permission::create([
                            'name'      => $permissionName,
                            'module_id' => $module->id,
                            'is_active' => $this->parseBool($permissionActive),
                        ]);
                        $created['permissions']++;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Import completed successfully.',
                'summary' => compact('created', 'updated', 'skipped', 'errors'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Import failed.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // ─── TEMPLATE ───

    private function parseBool(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['yes', '1', 'true'], true);
    }

    public function setup(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::: GET
        $selects = explode(',', $request->query('select', ''));

        $data = [];

        //:::::::::::::::::::::::::::::::::::: CONDITIONAL
        if (in_array('role', $selects)) {
            $data['roles'] = Role::select(['id', 'name'])->get();
        }

        //:::::::::::::::::::::::::::::::::::: CONDITIONAL
        if (in_array('module', $selects)) {
            $data['modules'] = Module::select(['id', 'name'])->get();
        }

        //:::::::::::::::::::::::::::::::::::: CONDITIONAL
        if (in_array('user', $selects)) {
            $data['user'] = User::select(['id', 'name'])->get();
        }

        return response()->json([
            'data' => $data
        ], 200);
    }

    public function indexLog(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'       => 'integer|min:1|max:100',
            'cursor'         => 'nullable|string',
            'keyword'        => 'nullable|string|max:255',
            'sort_direction' => 'in:asc,desc',
            'statusFilter'   => 'nullable|string|max:255',
            'methodFilter'   => 'nullable|string|max:255',
            'noIdenFilter'   => 'nullable|in:0,1',
            'date_from'      => 'nullable|date',
            'date_to'        => 'nullable|date|after_or_equal:date_from',
            'user_id'        => 'nullable|integer|exists:users,id',
            'ip'             => 'nullable|string|max:45',
            'url_filter'     => 'nullable|string|max:500',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: VALIDATE FILTER
        $perPage       = $validated['per_page'] ?? 10;
        $cursor        = $validated['cursor'] ?? null;
        $keyword       = $validated['keyword'] ?? null;
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $methodFilter  = $validated['methodFilter'] ?? null;
        $statusFilter  = $validated['statusFilter'] ?? null;
        $noIdenFilter  = $validated['noIdenFilter'] ?? null;
        $dateFrom      = $validated['date_from'] ?? null;
        $dateTo        = $validated['date_to'] ?? null;
        $userId        = $validated['user_id'] ?? null;
        $ipFilter      = $validated['ip'] ?? null;
        $urlFilter     = $validated['url_filter'] ?? null;

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $queryLog = ActivityLog::query()
            ->select([
                'id',
                'user_id',
                'method',
                'url',
                'request_data',
                'response_data',
                'ip',
                'user_agent',
                'response_status',
                'created_at',
            ]);

        //:::::::::::::::::::::::::::::::::::::::::: SEARCH
        if ($keyword) {
            $queryLog->where(function ($q) use ($keyword) {
                $q->where('method', 'ilike', "%{$keyword}%")
                    ->orWhere('url', 'ilike', "%{$keyword}%")
                    ->orWhere('ip', 'ilike', "%{$keyword}%");
            });
        }

        if ($methodFilter) {
            $queryLog->where('method', $methodFilter);
        }

        if ($statusFilter) {
            $queryLog->where('response_status', $statusFilter);
        }

        if ($noIdenFilter) {
            $queryLog->whereNull('user_id');
        }
        if ($dateFrom) {
            $queryLog->where('created_at', '>=', $dateFrom . ' 00:00:00');
        }

        if ($dateTo) {
            $queryLog->where('created_at', '<=', $dateTo . ' 23:59:59');
        }

        if ($userId) {
            $queryLog->where('user_id', $userId);
        }

        if ($ipFilter) {
            $queryLog->where('ip', 'ilike', "%{$ipFilter}%");
        }

        if ($urlFilter) {
            $queryLog->where('url', 'ilike', "%{$urlFilter}%");
        }
        $queryLog->with([
            'user:id,name,avatar',
        ])->orderBy('id', $sortDirection);
        $logs = $queryLog->cursorPaginate($perPage, ['*'], 'cursor', $cursor);
        $statuses = collect([200, 201, 204, 301, 302, 400, 401, 403, 404, 405, 422, 429, 500, 502, 503])
            ->map(fn($s) => [
                'id'   => $s,
                'name' => (string) $s,
            ])
            ->values();

        $methods = collect(['DELETE', 'GET', 'PATCH', 'POST', 'PUT'])
            ->map(fn($m) => [
                'id'   => $m,
                'name' => $m,
            ])
            ->values();

        return response()->json([
            'statuses' => $statuses,
            'methods'  => $methods,
            'data'     => $logs->items(),
            'meta'     => [
                'per_page'      => $perPage,
                'next_cursor'   => $logs->nextCursor()?->encode(),
                'prev_cursor'   => $logs->previousCursor()?->encode(),
                'has_more'      => $logs->hasMorePages(),
            ],
        ], 200);
    }

    public function indexModelLog(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'       => 'integer|min:1|max:100',
            'cursor'         => 'nullable|string',
            'keyword'        => 'nullable|string|max:255',
            'sort_direction' => 'in:asc,desc',
            'event'          => 'nullable|in:created,updated,deleted',
            'model_type'     => 'nullable|string|max:255',
            'user_id'        => 'nullable|integer|exists:users,id',
            'model_id'       => 'nullable|integer',
            'is_different'   => 'nullable|in:0,1',
            'date_from'      => 'nullable|date',
            'date_to'        => 'nullable|date|after_or_equal:date_from',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: VALIDATE FILTER
        $perPage       = $validated['per_page'] ?? 10;
        $cursor        = $validated['cursor'] ?? null;
        $keyword       = $validated['keyword'] ?? null;
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $event         = $validated['event'] ?? null;
        $modelType     = $validated['model_type'] ?? null;
        $userId        = $validated['user_id'] ?? null;
        $modelId       = $validated['model_id'] ?? null;
        $isDifferent   = $validated['is_different'] ?? null;
        $dateFrom      = $validated['date_from'] ?? null;
        $dateTo        = $validated['date_to'] ?? null;

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        // explicit select - excludes nothing heavy here, but keeps the column
        // list intentional and avoids pulling unused future columns
        $modelLogQuery = ModelLog::query()
            ->select([
                'id',
                'model_type',
                'model_id',
                'event',
                'is_different',
                'changes',
                'user_id',
                'created_at',
            ]);

        //:::::::::::::::::::::::::::::::::::::::::: SEARCH
        if ($keyword) {
            $modelLogQuery->where(function ($q) use ($keyword) {
                $q->where('model_type', 'ilike', "%{$keyword}%")
                    ->orWhere('event', 'ilike', "%{$keyword}%")
                    ->orWhereRaw('changes::text ilike ?', ["%{$keyword}%"]);
            });
        }

        if ($event) {
            $modelLogQuery->where('event', $event);
        }

        if ($modelType) {
            $modelLogQuery->where('model_type', 'ilike', "%{$modelType}%");
        }

        if ($userId) {
            $modelLogQuery->where('user_id', $userId);
        }

        if ($modelId) {
            $modelLogQuery->where('model_id', $modelId);
        }

        if ($isDifferent !== null) {
            $modelLogQuery->where('is_different', (bool) $isDifferent);
        }

        // plain range comparisons instead of whereDate() so the created_at index can be used
        if ($dateFrom) {
            $modelLogQuery->where('created_at', '>=', $dateFrom . ' 00:00:00');
        }

        if ($dateTo) {
            $modelLogQuery->where('created_at', '<=', $dateTo . ' 23:59:59');
        }

        //:::::::::::::::::::::::::::::::::::::::::: SORT + EAGER LOAD (only needed actor columns)
        $modelLogQuery->with([
            'actor:id,name,email,avatar',
        ])->orderBy('id', $sortDirection);

        //:::::::::::::::::::::::::::::::::::::::::: CURSOR PAGINATION
        // cursorPaginate uses a WHERE id > / < ? lookup instead of OFFSET,
        // so performance stays flat no matter how deep the user pages.
        $logs = $modelLogQuery->cursorPaginate($perPage, ['*'], 'cursor', $cursor);

        //:::::::::::::::::::::::::::::::::::::::::: DROPDOWN OPTIONS (STATIC)
        $events = collect(['created', 'deleted', 'updated'])
            ->map(fn($e) => [
                'id'   => $e,
                'name' => ucfirst($e),
            ])
            ->values();

        $modelTypes = collect([
            'Config',
            'Integration',
            'Language',
            'Module',
            'Permission',
            'PermissionRole',
            'Role',
            'Translation',
            'UserPermission',
            'UserRole',
        ])
            ->sort()
            ->map(fn($m) => [
                'id'   => $m,
                'name' => $m,
            ])
            ->values();

        //:::::::::::::::::::::::::::::::::::::::::: RESPONSE
        return response()->json([
            'events'      => $events,
            'model_types' => $modelTypes,
            'data'        => $logs->items(),
            'meta'        => [
                'per_page'    => $perPage,
                'next_cursor' => $logs->nextCursor()?->encode(),
                'prev_cursor' => $logs->previousCursor()?->encode(),
                'has_more'    => $logs->hasMorePages(),
            ],
        ], 200);
    }
}
