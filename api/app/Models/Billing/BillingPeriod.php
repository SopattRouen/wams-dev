<?php

namespace App\Models\Billing;

use App\Traits\BelongsToBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillingPeriod extends Model
{
    // One branch's period: its own dates, closed on its own (BelongsToBranch
    // limits lists to the current branch).
    use HasFactory, HasUuid, LogsActivity, BelongsToBranch;

    protected $table = 'billing_periods';

    protected $fillable = [
        'branch_id',
        'year',
        'month',
        'period_from',
        'period_to',
        'invoice_date',
        'payment_start_date',
        'due_date',
        'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'period_from' => 'date:Y-m-d',
            'period_to' => 'date:Y-m-d',
            'invoice_date' => 'date:Y-m-d',
            'payment_start_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'is_closed' => 'boolean',
        ];
    }

    public function readings()
    {
        return $this->hasMany(MeterReading::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function getLabelAttribute(): string
    {
        return sprintf('%02d/%d', $this->month, $this->year);
    }
}
