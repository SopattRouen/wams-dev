<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\Config;
use App\Models\Auth\Module;
use App\Models\Auth\Permission;
use App\Models\Auth\PermissionRole;
use App\Models\Auth\Role;
use App\Models\Auth\UserPermission;
use App\Models\Auth\UserRole;
use App\Models\User;
use App\Models\Master\Employee;
use App\Services\ExcelExportHelper;
use App\Services\StaffAccount;
use App\Support\CurrentBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FAQRCode\Google2FA;

class UserController extends Controller
{
    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'role_id'           => 'nullable|integer|min:1|exists:roles,id',
            'is_active'         => 'nullable|in:0,1',
        ] + \App\Support\ZoneFilter::rules());

        //:::::::::::::::::::::::::::::::::::::::::: VALIDATE FILTER
        $perPage        = $validated['per_page'] ?? 10;
        $keyword        = $validated['keyword'] ?? null;
        $sortDirection  = $validated['sort_direction'] ?? 'desc';
        $roleId         = $validated['role_id'] ?? null;
        $isActive       = $validated['is_active'] ?? null;

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $usersQuery = $this->filteredUsersQuery([
            'keyword'           => $keyword,
            'role_id'           => $roleId,
            'is_active'         => $isActive,
        ] + array_intersect_key($validated, \App\Support\ZoneFilter::rules()));

        //:::::::::::::::::::::::::::::::::::::::::: SORT
        $usersQuery
            ->with(['roles:id,name', 'branch:id,code,name_kh', 'branches:id,code,name_kh', 'employee:id,user_id,employee_code,role'])
            ->orderBy('id', $sortDirection);

        //:::::::::::::::::::::::::::::::::::::::::: PAGINATION
        $users = $usersQuery->paginate($perPage);

        //:::::::::::::::::::::::::::::::::::::::::: RESPONSE
        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ], 200);
    }

    // Shared WHERE-clause builder for index() and exportExcel() — keeps list & export filters in sync.
    private function filteredUsersQuery(array $filters)
    {
        $usersQuery = User::query()
            // A branch user only manages the users working in their branch.
            ->when(CurrentBranch::locked(), fn ($q) => $this->whereInBranch($q, CurrentBranch::id()));

        $rootConfig = Config::where('key', 'root_user')->first();
        if ($rootConfig && isset($rootConfig->value['username'])) {
            // A plain where('email', '!=', ...) silently drops every
            // NULL-email row too: in SQL, NULL != 'x' is NULL, not true.
            // Accounts may have a NULL email, so this must stay NULL-safe.
            $usersQuery->where(function ($query) use ($rootConfig) {
                $query->whereNull('email')
                    ->orWhere('email', '!=', $rootConfig->value['username']);
            });
        }

        //:::::::::::::::::::::::::::::::::::::::::: SEARCH
        if (!empty($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $usersQuery->where(function ($query) use ($keyword) {
                $query->where('name', 'ilike', "%{$keyword}%")
                    ->orWhere('email', 'ilike', "%{$keyword}%");
            });
        }

        //:::::::::::::::::::::::::::::::::::::::::: FILTER
        if (!empty($filters['role_id'])) {
            $roleId = $filters['role_id'];
            $usersQuery->whereHas('roles', function ($query) use ($roleId) {
                $query->where('roles.id', $roleId);
            });
        }

        if (!is_null($filters['is_active'] ?? null)) {
            $usersQuery->where('is_active', $filters['is_active']);
        }

        // Zones picked: users whose staff record is in those zones (sub-zones
        // included). Only a branch: the user's branch (all-branch users, with
        // no branch, are left out).
        if (!empty($filters['zone_ids']) || !empty($filters['zone_id'])) {
            $zoneIds = \App\Support\ZoneFilter::ids($filters);
            $usersQuery->whereHas('employee.zones', fn ($q) => $q->whereIn('zones.id', $zoneIds));
        } elseif (!empty($filters['branch_id'])) {
            $this->whereInBranch($usersQuery, (int) $filters['branch_id']);
        }

        return $usersQuery;
    }

    // Users working in a branch (their home branch or one more of theirs).
    private function whereInBranch($query, ?int $branchId)
    {
        return $query->where(fn ($q) => $q->where('users.branch_id', $branchId)
            ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $branchId)));
    }

    // A branch user only reaches the users working in the current branch.
    private function inScope(User $user): bool
    {
        return !CurrentBranch::locked() || in_array(CurrentBranch::id(), $user->branchIds(), true);
    }

    // branch_ids (first = home) or the older single branch_id.
    private function requestedBranches(array $validated): array
    {
        $ids = array_key_exists('branch_ids', $validated)
            ? ($validated['branch_ids'] ?? [])
            : array_filter([$validated['branch_id'] ?? null]);

        return CurrentBranch::assignable($ids);
    }

    public function exportExcel(Request $request)
    {
        try {
            //:::::::::::::::::::::::::::::::::::: GET FILTER
            $validated = $request->validate([
                'keyword'           => 'nullable|string|max:255',
                'role_id'           => 'nullable|integer|min:1|exists:roles,id',
                'is_active'         => 'nullable|in:0,1',
            ] + \App\Support\ZoneFilter::rules());

            //:::::::::::::::::::::::::::::::::::: QUERY
            $users = $this->filteredUsersQuery($validated)
                ->with(['roles:id,name'])
                ->orderBy('id', 'asc')
                ->get();

            //:::::::::::::::::::::::::::::::::::: BUILD ROWS
            $yesNo = fn ($value) => $value ? 'Yes' : 'No';

            $rows = $users->map(function (User $user) use ($yesNo) {
                return [
                    'id'                    => $user->id,
                    'name'                  => $user->name,
                    'title'                 => $user->title,
                    'email'                 => $user->email,
                    'phone_number'          => $user->phone_number,
                    // Passwords are hashed and never exported — column kept blank on purpose.
                    'password'              => '',
                    'roles'                 => $user->roles->pluck('name')->implode(', '),
                    'status'                => $user->is_active ? 'Active' : 'Inactive',
                    'is_register_user'      => $yesNo($user->is_register_user),
                    'is_reporter'           => $yesNo($user->is_reporter),
                    'enable_2fa'            => $yesNo($user->enable_2fa),
                    'email_verified_at'     => optional($user->email_verified_at)->format('Y-m-d H:i:s'),
                    'created_at'            => optional($user->created_at)->format('Y-m-d H:i:s'),
                    'updated_at'            => optional($user->updated_at)->format('Y-m-d H:i:s'),
                ];
            })->all();

            //:::::::::::::::::::::::::::::::::::: COLUMNS
            $columns = [
                ['key' => 'id', 'label' => 'ID'],
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'title', 'label' => 'Title'],
                ['key' => 'email', 'label' => 'Email'],
                ['key' => 'phone_number', 'label' => 'Phone Number'],
                ['key' => 'password', 'label' => 'Password'],
                ['key' => 'roles', 'label' => 'Roles'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'is_register_user', 'label' => 'Registered User'],
                ['key' => 'is_reporter', 'label' => 'Reporter'],
                ['key' => 'enable_2fa', 'label' => '2FA Enabled'],
                ['key' => 'email_verified_at', 'label' => 'Email Verified At'],
                ['key' => 'created_at', 'label' => 'Created At'],
                ['key' => 'updated_at', 'label' => 'Updated At'],
            ];

            $infoRows = [
                ['label' => 'Exported At', 'value' => now()->format('Y-m-d H:i:s')],
                ['label' => 'Total Users', 'value' => count($rows)],
            ];

            $base64 = ExcelExportHelper::toBase64($rows, $columns, $infoRows, 'Users');

            return response()->json([
                'data'      => $base64,
                'filename'  => 'users-export-' . now()->format('Ymd-His') . '.xlsx',
            ]);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(
                [
                    'error' => 'Failed to export users'
                ],
                500
            );
        }
    }

    public function getUserById(User $user)
    {
        // A branch user only sees the users of their branch.
        abort_unless($this->inScope($user), 404);

        $user->load(['roles:id', 'employee:id,user_id,employee_code,role,zone_id', 'employee.zones:id,code,name']);

        $data = $user->toArray();
        $data['roles'] = $user->roles->pluck('id')->toArray();
        $data['branch_ids'] = $user->branchIds();

        return response()->json([
            'data' => $data,
        ], 200);
    }

    public function deleteUser(Request $request, User $user)
    {
        abort_unless($this->inScope($user), 404);

        try {
            $user->delete();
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

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($this->inScope($user), 404);

        try {
            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'new_password'              => 'required|string|min:6|max:30',
            ]);

            //:::::::::::::::::::::::::::::::::::: UPDATE
            $user->update([
                'password'          => Hash::make($validated['new_password']),
            ]);
            app(StaffAccount::class)->syncFromUser($user, $validated['new_password']);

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


    public function createUser(Request $request)
    {
        try {
            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'              => 'required|string|min:3|max:100',
                'title'             => 'nullable|string|max:100',
                // The login: no spaces (e.g. sok.dara).
                'email'             => ['required', 'string', 'max:100', StaffAccount::USERNAME_RULE, 'unique:users,email', Rule::unique('employees', 'username')],
                'phone_number'      => 'required|string|min:9|max:12|unique:users,phone_number',
                'password'          => 'required|string|min:6|max:30',
                // Staff (meter reader, cashier…) get their role from the job below.
                'role_id'           => 'required_without:employee|array',
                'role_id.*'         => 'integer|exists:roles,id',
                'is_register_user'  => 'nullable|boolean',
                'branch_id'         => [Rule::requiredIf(fn () => $request->filled('employee') && !CurrentBranch::id() && !$request->filled('branch_ids')), 'nullable', 'integer', 'exists:branches,id'],
                // Several branches (first = home); none = every branch (admin).
                'branch_ids'        => 'nullable|array',
                'branch_ids.*'      => 'integer|distinct|exists:branches,id',
                // Optional: this account is also a staff record (Employees).
                'employee'                  => 'nullable|array',
                'employee.employee_code'    => ['required_with:employee', 'string', 'max:20', 'unique:employees,employee_code'],
                'employee.role'             => ['required_with:employee', Rule::in(array_keys(StaffAccount::ROLES))],
                'employee.zone_ids'         => 'nullable|array',
                'employee.zone_ids.*'       => 'integer|distinct|exists:zones,id',
            ], [
                'email.regex' => 'The username can only have letters, digits and . _ - @ (no spaces).',
                'branch_id.required' => 'A staff member needs a branch.',
            ]);

            // The staff zones must be in the user's branches (checked before saving anything).
            $branchIds = $this->requestedBranches($validated);
            $branchId = $branchIds[0] ?? null;
            if (!empty($validated['employee']) && !$branchId) {
                throw ValidationException::withMessages(['branch_ids' => __('A staff member needs a branch.')]);
            }
            $zoneIds = $validated['employee']['zone_ids'] ?? [];
            CurrentBranch::checkZones($zoneIds, $branchIds, 'employee.zone_ids');

            //:::::::::::::::::::::::::::::::::::: CREATE USER
            $newUser = User::create([
                'name'              => $validated['name'],
                'title'             => $validated['title'] ?? null,
                'email'             => $validated['email'],
                'phone_number'      => $validated['phone_number'],
                'password'          => Hash::make($validated['password']),
                'is_register_user'  => $validated['is_register_user'] ?? false,
                // None = every branch; a branch user only creates users of their branches.
                'branch_id'         => $branchId,
            ]);
            $newUser->syncBranches($branchIds);

            //:::::::::::::::::::::::::::::::::::: ASSIGN ROLES TO USER
            foreach ($validated['role_id'] ?? [] as $roleId) {
                UserRole::create([
                    'user_id' => $newUser->id,
                    'role_id' => $roleId,
                ]);
            }

            //:::::::::::::::::::::::::::::::::::: STAFF RECORD (optional)
            if (!empty($validated['employee'])) {
                $employee = Employee::create([
                    'user_id'       => $newUser->id,
                    'branch_id'     => $newUser->branch_id,
                    'employee_code' => $validated['employee']['employee_code'],
                    'full_name'     => $newUser->name,
                    'role'          => $validated['employee']['role'],
                    'phone'         => $newUser->phone_number,
                    'username'      => $newUser->email,
                    'password'      => $validated['password'],
                    'is_active'     => true,
                ]);
                $employee->syncZones($zoneIds);
                app(StaffAccount::class)->syncFromEmployee($employee, $validated['password'], $branchIds);
            }

            DB::commit();

            return response()->json(['message' => 'Created successfully'], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json([
                'error' => 'Failed to create' . $e
            ], 500);
        }
    }

    public function editUser(Request $request, User $user)
    {
        abort_unless($this->inScope($user), 404);

        try {
            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name'              => 'required|string|min:3|max:100',
                'title'             => 'nullable|string|max:100',
                'email'             => ['required', 'string', 'max:100', StaffAccount::USERNAME_RULE, 'unique:users,email,' . $user->id . ',id',
                    Rule::unique('employees', 'username')->where(fn ($q) => $q->where(fn ($w) => $w->whereNull('user_id')->orWhere('user_id', '!=', $user->id)))],
                'phone_number'      => 'required|string|min:9|max:12|unique:users,phone_number,' . $user->id . ',id',
                'role_id'           => 'nullable|array',
                'role_id.*'         => 'integer|exists:roles,id',
                'is_register_user'  => 'nullable|boolean',
                'branch_id'         => 'nullable|integer|exists:branches,id',
                'branch_ids'        => 'nullable|array',
                'branch_ids.*'      => 'integer|distinct|exists:branches,id',
            ]);

            //:::::::::::::::::::::::::::::::::::: UPDATE USER
            $user->name         = $validated['name'];
            $user->title        = $validated['title'] ?? null;
            $user->email        = $validated['email'];
            $user->phone_number = $validated['phone_number'];
            if (array_key_exists('is_register_user', $validated)) {
                $user->is_register_user = $validated['is_register_user'];
            }
            $user->save();

            // Branches sent: first = home. A branch user keeps the target's
            // branches they can't manage and only changes their own.
            if ($request->has('branch_ids') || $request->has('branch_id')) {
                $branchIds = $this->requestedBranches($validated);
                if (CurrentBranch::locked()) {
                    $others = array_diff($user->branchIds(), CurrentBranch::allowedIds());
                    $branchIds = array_values(array_unique([...$branchIds, ...$others]));
                }
                $user->syncBranches($branchIds);
                $employee = $user->employee;
                if ($employee) {
                    CurrentBranch::checkZones($employee->zones()->pluck('zones.id')->all(), $branchIds);
                }
            }

            //:::::::::::::::::::::::::::::::::::: SYNC ROLES
            UserRole::where('user_id', $user->id)->delete();

            if (!empty($validated['role_id'])) {
                foreach ($validated['role_id'] as $roleId) {
                    UserRole::create([
                        'user_id' => $user->id,
                        'role_id' => $roleId,
                    ]);
                }
            }

            // Its staff record (if any) follows: name, login, phone, branch.
            app(StaffAccount::class)->syncFromUser($user);

            DB::commit();

            return response()->json(['message' => 'User updated successfully'], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json([
                'error' => 'Failed to update user'
            ], 500);
        }
    }


    public function toggleStatus(User $user)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            $user->update([
                'is_active'  => !$user->is_active
            ]);
            app(StaffAccount::class)->syncFromUser($user);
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

    public function toggleReporter(User $user)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            $user->update([
                'is_reporter'  => !$user->is_reporter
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

    public function logoutUser(User $user)
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        return response()->json(['message' => 'Successfully logged out']);
    }

    public function addNewPermission(User $user, Permission $permission)
    {
        try {

            //:::::::::::::::::::::::::::::::::::: update
            UserPermission::create([
                'user_id' => $user->id,
                'permission_id' => $user->id,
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

    public function updateUserPermission(Request $request, User $user)
    {
        try {
            DB::beginTransaction();

            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'permission_id'     => 'nullable|array',
                'permission_id.*'   => 'integer|exists:permissions,id',
            ]);

            //:::::::::::::::::::::::::::::::::::: DELETE OLD PERMISSIONS
            UserPermission::where('user_id', $user->id)->delete();

            //:::::::::::::::::::::::::::::::::::: INSERT NEW PERMISSIONS
            foreach ($validated['permission_id'] as $permissionId) {
                UserPermission::create([
                    'user_id' => $user->id,
                    'permission_id' => $permissionId,
                ]);
            }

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

    public function getUserPermission(User $user)
    {
        //::::::::::::::::::::::::::::::::::::: Get user direct permission IDs
        $userPermissions = UserPermission::where('user_id', $user->id)->pluck('permission_id');

        //::::::::::::::::::::::::::::::::::::: Get user role permission IDs
        $userRoleIds = UserRole::where('user_id', $user->id)->pluck('role_id');
        $rolePermissionIds = PermissionRole::whereIn('role_id', $userRoleIds)
            ->pluck('permission_id')
            ->unique();

        //::::::::::::::::::::::::::::::::::::: Load all active modules with their permissions
        $modules = Module::where('is_active', true)
            ->with(['permissions' => function ($query) {
                $query->where('is_active', true);
            }])
            ->get();

        //::::::::::::::::::::::::::::::::::::: Map and group permissions under each module
        $grouped = $modules->map(function ($module) use ($rolePermissionIds) {
            return [
                'module' => $module->name,
                'permissions' => $module->permissions->map(function ($permission) use ($rolePermissionIds) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'disabled' => $rolePermissionIds->contains($permission->id),
                    ];
                }),
            ];
        });

        return response()->json([
            'data' => [
                'permissions' => $grouped,
                'user_permissions' => $userPermissions,
            ]
        ], 200);
    }

    public function enable2FA(User $user)
    {
        $google2fa = new Google2FA();

        // Generate and store secret
        $secret = $google2fa->generateSecretKey();
        $user->google2fa_secret = $secret;
        $user->enable_2fa = true;
        $user->save();

        // Delete all sessions
        DB::table('sessions')->where('user_id', $user->id)->delete();

        // Generate QR code URL
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            'PHARMACY - CALMETTE',
            $user->email,
            $secret
        );

        return response()->json([
            'otpauth_url' => $qrCodeUrl
        ]);
    }

    public function disable2FA(User $user)
    {
        $user->google2fa_secret = '';
        $user->enable_2fa = false;
        $user->save();
        return response()->json([
            'message' => 'Updated Successfully'
        ]);
    }
}
