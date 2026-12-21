<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasUuid;

class Integration extends Model
{
    use SoftDeletes, LogsActivity, HasUuid;

    protected $table = 'integration';

    protected $fillable = [
        'name',
        'api_key',
        'secret',
        'permissions',
        'allowed_ips',
        'is_active',
        'expires_at',
        'last_used_at',
        'rate_limit',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'permissions'  => 'array',
        'allowed_ips'  => 'array',
        'is_active'    => 'boolean',
        'expires_at'   => 'datetime',
        'last_used_at' => 'datetime',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? []);
    }
}
