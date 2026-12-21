<?php

namespace App\Models\Master;

use App\Traits\BelongsToBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use HasFactory, HasUuid, LogsActivity, BelongsToBranch;

    protected $table = 'zones';

    protected $fillable = [
        'branch_id',
        'parent_id',
        'code',
        'name',
        'description',
    ];

    public function parent()
    {
        return $this->belongsTo(Zone::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Zone::class, 'parent_id')->orderBy('code');
    }

    public function connections()
    {
        return $this->hasMany(\App\Models\Customer\Connection::class);
    }

    // Printed on the invoice, e.g. D(DI) for a sub-zone.
    public function getLabelAttribute(): string
    {
        return $this->parent ? "{$this->parent->code}({$this->code})" : $this->code;
    }
}
