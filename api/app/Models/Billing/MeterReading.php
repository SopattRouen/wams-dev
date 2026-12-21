<?php

namespace App\Models\Billing;

use App\Models\Customer\Meter;
use App\Models\Master\Employee;
use App\Support\CurrentBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MeterReading extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    protected $table = 'meter_readings';

    // A reading belongs to the branch of its meter's connection.
    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if (CurrentBranch::id()) {
                $query->whereHas('meter.connection');
            }
        });
    }

    protected $fillable = [
        'meter_id',
        'billing_period_id',
        'previous_reading',
        'current_reading',
        'consumption',
        'reading_date',
        'reading_type',
        'read_by',
        'photo_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'previous_reading' => 'integer',
            'current_reading' => 'integer',
            'consumption' => 'integer',
            'reading_date' => 'date:Y-m-d',
        ];
    }

    public function meter()
    {
        return $this->belongsTo(Meter::class);
    }

    public function billingPeriod()
    {
        return $this->belongsTo(BillingPeriod::class);
    }

    public function reader()
    {
        return $this->belongsTo(Employee::class, 'read_by');
    }

    // The account that entered the reading (set from the login).
    public function enteredByUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'entered_by');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }
}
