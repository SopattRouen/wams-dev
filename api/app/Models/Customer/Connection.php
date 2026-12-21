<?php

namespace App\Models\Customer;

use App\Models\Master\Tariff;
use App\Models\Master\Zone;
use App\Support\CurrentBranch;
use App\Traits\HasAddress;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Connection extends Model
{
    use HasAddress, HasFactory, HasUuid, LogsActivity;

    protected $table = 'connections';

    // A connection belongs to the branch of its zone.
    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if (CurrentBranch::id()) {
                $query->whereHas('zone');
            }
        });
    }

    protected $fillable = [
        'location_code',
        'customer_id',
        'zone_id',
        'tariff_id',
        'village',
        'commune',
        'latitude',
        'longitude',
        'connection_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'connection_date' => 'date:Y-m-d',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function tariff()
    {
        return $this->belongsTo(Tariff::class);
    }

    public function meters()
    {
        return $this->hasMany(Meter::class);
    }

    // The meter currently installed on this connection (one active meter per
    // connection is enforced by MeterController). Not latestOfMany(): its
    // self-join makes the columns picked in with('activeMeter:id,…') ambiguous.
    public function activeMeter()
    {
        return $this->hasOne(Meter::class)->where('meters.status', 'active')->orderByDesc('meters.id');
    }
}
