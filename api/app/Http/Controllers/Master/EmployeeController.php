<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Employee;
use Illuminate\Http\Request;
use App\Services\StaffAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public const ROLES = ['admin', 'manager', 'meter_reader', 'cashier', 'technician'];

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'role'              => ['nullable', Rule::in(self::ROLES)],
            'is_active'         => 'nullable|in:0,1',
        ] + \App\Support\ZoneFilter::rules());

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Employee::query()->with(['zones:id,code,name', 'branch:id,code,name_kh', 'user.branches:id,code,name_kh']);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('employee_code', 'ilike', "%{$keyword}%")
                    ->orWhere('full_name', 'ilike', "%{$keyword}%")
                    ->orWhere('username', 'ilike', "%{$keyword}%")
                    ->orWhere('phone', 'ilike', "%{$keyword}%");
            });
        }

        if (!empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }

        // Zones picked: employees working any of those zones (sub-zones
        // included). Only a branch: the employee's branch (also those with no zone).
        if (!empty($validated['zone_ids']) || !empty($validated['zone_id'])) {
            $zoneIds = \App\Support\ZoneFilter::ids($validated);
            $query->whereHas('zones', fn ($q) => $q->whereIn('zones.id', $zoneIds));
        } elseif (!empty($validated['branch_id'])) {
            $branchId = (int) $validated['branch_id'];
            $query->where(fn ($q) => $q->where('employees.branch_id', $branchId)
                ->orWhereIn('employees.user_id', fn ($s) => $s->select('user_id')->from('branch_user')->where('branch_id', $branchId)));
        }

        if (isset($validated['is_active'])) {
            $query->where('is_active', $validated['is_active']);
        }

        $query->orderBy('id', $validated['sort_direction'] ?? 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Select options, e.g. ?role=meter_reader
    public function options(Request $request)
    {
        $query = Employee::where('is_active', true)->orderBy('full_name');

        if ($request->filled('role')) {
            $query->whereIn('role', explode(',', $request->query('role')));
        }

        return response()->json([
            'data' => $query->get(['id', 'employee_code', 'full_name', 'role']),
        ], 200);
    }

    public function show(Employee $employee)
    {
        $employee->load(['branch:id,code,name_kh', 'zones:id,code,name']);

        return response()->json(['data' => $employee->toArray() + ['branch_ids' => $employee->branchIds()]], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $request->validate($this->rules());
            $branchIds = $this->branches($validated);
            $zoneIds = $this->checkedZones($validated, $branchIds);

            // The employee, its zones and the account it signs in with, together.
            DB::transaction(function () use ($validated, $zoneIds, $branchIds) {
                $employee = Employee::create($validated);
                $employee->syncZones($zoneIds);
                app(StaffAccount::class)->syncFromEmployee($employee, $validated['password'], $branchIds);
            });

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Employee $employee)
    {
        return $this->attempt(function () use ($request, $employee) {
            $validated = $request->validate($this->rules($employee));
            $branchIds = $this->branches($validated, $employee);
            $zoneIds = $this->checkedZones($validated, $branchIds, $employee);

            // Blank password on edit = keep the current one.
            if (empty($validated['password'])) {
                unset($validated['password']);
            }

            DB::transaction(function () use ($employee, $validated, $zoneIds, $branchIds) {
                $employee->update($validated);
                $employee->syncZones($zoneIds);
                app(StaffAccount::class)->syncFromEmployee($employee, $validated['password'] ?? null, $branchIds);
            });

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function toggleStatus(Employee $employee)
    {
        return $this->attempt(function () use ($employee) {
            $employee->update(['is_active' => !$employee->is_active]);
            // Inactive staff can't sign in either.
            $employee->user?->forceFill(['is_active' => $employee->is_active])->save();

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(Employee $employee)
    {
        return $this->attempt(function () use ($employee) {
            // Its account stays (history) but can't sign in any more.
            $employee->user?->forceFill(['is_active' => false])->save();
            $employee->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    private function rules(?Employee $employee = null): array
    {
        return [
            'branch_id'     => [\Illuminate\Validation\Rule::requiredIf(fn () => !\App\Support\CurrentBranch::id() && !request()->filled('branch_ids')), 'nullable', 'integer', 'exists:branches,id'],
            // Several branches (first = home); replaces branch_id when sent.
            'branch_ids'    => 'nullable|array',
            'branch_ids.*'  => 'integer|distinct|exists:branches,id',
            'employee_code' => ['required', 'string', 'max:20', Rule::unique('employees', 'employee_code')->ignore($employee?->id)],
            'full_name'     => 'required|string|max:150',
            'role'          => ['required', Rule::in(self::ROLES)],
            'phone'         => 'nullable|string|max:20',
            'email'         => ['nullable', 'email', 'max:150', Rule::unique('employees', 'email')->ignore($employee?->id)],
            'zone_ids'      => 'nullable|array',
            'zone_ids.*'    => 'integer|distinct|exists:zones,id',
            // Also the login of its user account: no spaces.
            'username'      => ['required', 'string', 'max:50', StaffAccount::USERNAME_RULE, Rule::unique('employees', 'username')->ignore($employee?->id)],
            'password'      => [$employee ? 'nullable' : 'required', 'string', 'min:6', 'max:30'],
            'is_active'     => 'nullable|boolean',
        ];
    }

    // Its branches (first = home): branch_ids, else branch_id; sets branch_id to the home one.
    private function branches(array &$validated, ?Employee $employee = null): array
    {
        $ids = !empty($validated['branch_ids']) ? $validated['branch_ids']
            : array_filter([$validated['branch_id'] ?? $employee?->branch_id ?? \App\Support\CurrentBranch::id()]);
        if ($employee && \App\Support\CurrentBranch::locked()) {
            // Keep the branches the current user can't manage.
            $others = array_diff($employee->branchIds(), \App\Support\CurrentBranch::allowedIds());
            $ids = [...\App\Support\CurrentBranch::assignable($ids), ...$others];
        } else {
            $ids = \App\Support\CurrentBranch::assignable($ids);
        }
        $ids = array_values(array_unique($ids));
        if (!$ids) {
            throw \Illuminate\Validation\ValidationException::withMessages(['branch_ids' => __('A staff member needs a branch.')]);
        }
        $validated['branch_id'] = $ids[0];
        unset($validated['branch_ids']);

        return $ids;
    }

    // The zones picked (or kept), which must all be in the employee's branches.
    private function checkedZones(array $validated, array $branchIds, ?Employee $employee = null): array
    {
        $zoneIds = array_key_exists('zone_ids', $validated) || !$employee
            ? ($validated['zone_ids'] ?? [])
            : $employee->zones()->pluck('zones.id')->all();
        \App\Support\CurrentBranch::checkZones($zoneIds, $branchIds);

        return $zoneIds;
    }
}
