<?php

namespace App\Models\Master;

use App\Traits\BelongsToBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory, HasUuid, LogsActivity, BelongsToBranch;

    protected $table = 'employees';

    protected $fillable = [
        'branch_id',
        'user_id',
        'employee_code',
        'full_name',
        'role',
        'phone',
        'email',
        'zone_id',
        'username',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    // In a branch: its home branch, or another branch its account works in.
    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (\Illuminate\Database\Eloquent\Builder $query) {
            if ($id = \App\Support\CurrentBranch::id()) {
                $query->where(fn ($q) => $q->where('employees.branch_id', $id)
                    ->orWhereIn('employees.user_id', fn ($s) => $s->select('user_id')->from('branch_user')->where('branch_id', $id)));
            }
        });
    }

    /** Every branch it works in (home first). */
    public function branchIds(): array
    {
        $others = $this->user_id
            ? \Illuminate\Support\Facades\DB::table('branch_user')->where('user_id', $this->user_id)->pluck('branch_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return array_values(array_unique(array_filter([(int) $this->branch_id, ...$others])));
    }

    // The account it signs in with.
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    // The first of its zones (kept for older code).
    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    // Every zone it works.
    public function zones()
    {
        return $this->belongsToMany(Zone::class, 'employee_zone')->withTimestamps()->orderBy('zones.code');
    }

    // Saves its zones; zone_id follows as the first of them.
    public function syncZones(array $zoneIds): void
    {
        $zoneIds = array_values(array_unique(array_map('intval', $zoneIds)));
        $this->zones()->sync($zoneIds);
        $this->forceFill(['zone_id' => $zoneIds[0] ?? null])->save();
    }
}
