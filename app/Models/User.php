<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Auth\Permission;
use App\Models\Auth\PermissionRole;
use App\Models\Auth\Role;
use App\Models\Auth\UserPermission;
use App\Models\Auth\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Traits\HasUuid;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, SoftDeletes, HasUuid;

    protected $fillable = [
        'branch_id',
        'name',
        'title',
        'email',
        'is_reporter',
        'phone_number',
        'password',
        'role_id',
        'avatar',
        'is_active',
        'is_register_user',
        'enable_2fa',
        'google2fa_secret',
        'two_factor_verified_at',
        'two_factor_key',
        'temp_2fa_secret',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'two_factor_key',
        'temp_2fa_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_register_user' => 'boolean',
            'enable_2fa' => 'boolean',
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function hasPermission(string $permissionName): bool
    {
        // ::::::::::::::::::::::::::::::::::::: GET USER ROLE IDs
        $roleIds = UserRole::where('user_id', $this->id)
            ->whereHas('role', function ($query) {
                $query->where('is_active', true)
                    ->whereNull('deleted_at');
            })
            ->pluck('role_id');

        // ::::::::::::::::::::::::::::::::::::: GET PERMISSION IDs FROM ROLES
        $permissionIdsFromRoles = PermissionRole::whereIn('role_id', $roleIds)->pluck('permission_id');

        // ::::::::::::::::::::::::::::::::::::: GET PERMISSION IDs FROM USER
        $permissionIdsFromUser = UserPermission::where('user_id', $this->id)->pluck('permission_id');

        // ::::::::::::::::::::::::::::::::::::: MERGE AND REMOVE DUPLICATES
        $allPermissionIds = $permissionIdsFromRoles->merge($permissionIdsFromUser)->unique();

        // ::::::::::::::::::::::::::::::::::::: CHECK BY NAME & ACTIVE FLAGS
        return Permission::whereIn('id', $allPermissionIds)
            ->where('name', $permissionName)
            ->where('is_active', true)
            ->whereHas('module', function ($query) {
                $query->where('is_active', true);
            })
            ->exists();
    }

    // ::::::::::::::::::::::::::::::::::::::::::::::::::::
    // The staff record when this account belongs to an employee.
    public function employee()
    {
        return $this->hasOne(\App\Models\Master\Employee::class)->withoutGlobalScope('branch');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    // The home branch (the default one); none = every branch (admin).
    public function branch()
    {
        return $this->belongsTo(\App\Models\Master\Branch::class);
    }

    // Every branch this user works in (the home branch included).
    public function branches()
    {
        return $this->belongsToMany(\App\Models\Master\Branch::class, 'branch_user')->withTimestamps();
    }

    /** Ids of the branches this user works in; [] = every branch (admin). */
    public function branchIds(): array
    {
        if (!$this->branch_id) {
            return [];
        }
        $ids = $this->branches()->pluck('branches.id')->map(fn ($id) => (int) $id)->all();

        return array_values(array_unique([(int) $this->branch_id, ...$ids]));
    }

    /**
     * Saves the branches: the first one is the home branch; none = every
     * branch (admin).
     */
    public function syncBranches(array $branchIds): void
    {
        $branchIds = array_values(array_unique(array_map('intval', array_filter($branchIds))));
        $this->forceFill(['branch_id' => $branchIds[0] ?? null])->save();
        $this->branches()->sync($branchIds);
    }
}
