<?php

namespace App\Models\Customer;

use App\Models\Billing\MeterReading;
use App\Support\CurrentBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Meter extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    protected $table = 'meters';

    // A meter belongs to the branch of its connection; meters in stock (no
    // connection) are visible to every branch.
    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if (CurrentBranch::id()) {
                $query->where(fn ($q) => $q->whereNull('meters.connection_id')->orWhereHas('connection'));
            }
        });
    }

    protected $fillable = [
        'meter_number',
        'connection_id',
        'meter_size',
        'initial_reading',
        'installed_at',
        'removed_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'initial_reading' => 'integer',
            'installed_at' => 'date:Y-m-d',
            'removed_at' => 'date:Y-m-d',
        ];
    }

    public function connection()
    {
        return $this->belongsTo(Connection::class);
    }

    public function readings()
    {
        return $this->hasMany(MeterReading::class);
    }

    // The reading a new period starts from: the last reading before that
    // period, or the meter's initial reading.
    public function previousReadingFor(?int $billingPeriodId = null): int
    {
        $query = $this->readings()->join('billing_periods', 'billing_periods.id', '=', 'meter_readings.billing_period_id');

        if ($billingPeriodId) {
            $period = \App\Models\Billing\BillingPeriod::find($billingPeriodId);
            if ($period) {
                $query->where(function ($q) use ($period) {
                    $q->where('billing_periods.year', '<', $period->year)
                        ->orWhere(function ($q) use ($period) {
                            $q->where('billing_periods.year', $period->year)
                                ->where('billing_periods.month', '<', $period->month);
                        });
                });
            }
        }

        $last = $query->orderByDesc('billing_periods.year')
            ->orderByDesc('billing_periods.month')
            ->value('meter_readings.current_reading');

        return $last ?? $this->initial_reading;
    }
}
