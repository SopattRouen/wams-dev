<?php

namespace App\Models\Billing;

use App\Models\Customer\Connection;
use App\Models\Customer\Customer;
use App\Models\Customer\Meter;
use App\Models\Master\Employee;
use App\Traits\BelongsToBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory, HasUuid, LogsActivity, BelongsToBranch;

    protected $table = 'invoices';

    protected $fillable = [
        'branch_id',
        'invoice_number',
        'customer_id',
        'connection_id',
        'meter_id',
        'billing_period_id',
        'meter_reading_id',
        'invoice_date',
        'payment_start_date',
        'period_from',
        'period_to',
        'due_date',
        'zone_label',
        'location_code',
        'meter_number',
        'meter_size',
        'previous_reading',
        'current_reading',
        'consumption',
        'last_payment_date',
        'balance_brought_forward',
        'payment_received',
        'balance_at_billing_date',
        'current_charges',
        'total_balance',
        'total_due',
        'amount_paid',
        'paid_date',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date:Y-m-d',
            'payment_start_date' => 'date:Y-m-d',
            'period_from' => 'date:Y-m-d',
            'period_to' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'last_payment_date' => 'date:Y-m-d',
            'paid_date' => 'date:Y-m-d',
            'previous_reading' => 'integer',
            'current_reading' => 'integer',
            'consumption' => 'integer',
            'balance_brought_forward' => 'integer',
            'payment_received' => 'integer',
            'balance_at_billing_date' => 'integer',
            'current_charges' => 'integer',
            'total_balance' => 'integer',
            'total_due' => 'integer',
            'amount_paid' => 'integer',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function connection()
    {
        return $this->belongsTo(Connection::class);
    }

    public function meter()
    {
        return $this->belongsTo(Meter::class);
    }

    public function billingPeriod()
    {
        return $this->belongsTo(BillingPeriod::class);
    }

    public function meterReading()
    {
        return $this->belongsTo(MeterReading::class);
    }

    public function creator()
    {
        return $this->belongsTo(Employee::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    // Invoices that are money: issued (paid or not). Drafts wait for the
    // accountant to issue them; cancelled ones never count.
    public function scopeBilled($query)
    {
        return $query->whereNotIn($this->qualifyColumn('status'), ['draft', 'cancelled']);
    }

    // The next billed invoice of the same connection (a later billing period).
    // It took over this invoice's unpaid balance (balance brought forward).
    public const NEXT_INVOICE_SQL = "select n.id from invoices n
        join billing_periods np on np.id = n.billing_period_id
        where n.connection_id = invoices.connection_id
          and n.status not in ('draft', 'cancelled')
          and (np.year, np.month) > (select bp.year, bp.month from billing_periods bp where bp.id = invoices.billing_period_id)
        order by np.year, np.month limit 1";

    // Unpaid (or part-paid) money invoice.
    public const UNPAID_SQL = "invoices.status not in ('draft', 'cancelled', 'paid') and invoices.amount_paid < invoices.total_due";

    // The invoice its unpaid balance was carried into (with withCarriedTo()).
    public function carriedTo()
    {
        return $this->belongsTo(self::class, 'carried_to_id');
    }

    // Adds carried_to_id: the newer invoice now holding this one's unpaid
    // balance as debt (null when paid, or when it is still the latest).
    public function scopeWithCarriedTo($query)
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('invoices.*');
        }

        return $query->selectRaw('(case when ' . self::UNPAID_SQL . ' then (' . self::NEXT_INVOICE_SQL . ') end) as carried_to_id');
    }

    // Only invoices whose balance was carried into a newer one ($carried = true), or only the others.
    public function scopeCarried($query, bool $carried = true)
    {
        $sql = '(' . self::UNPAID_SQL . ' and exists (' . self::NEXT_INVOICE_SQL . '))';

        return $carried ? $query->whereRaw($sql) : $query->whereRaw("not {$sql}");
    }

    // Issued invoices past their due date and still unpaid become overdue
    // (part-paid ones keep their status). Run daily and before listing.
    public static function markOverdue(): int
    {
        return static::withoutGlobalScope('branch')
            ->where('status', 'issued')
            ->where('due_date', '<', now()->toDateString())
            ->whereColumn('amount_paid', '<', 'total_due')
            ->update(['status' => 'overdue', 'updated_at' => now()]);
    }

    public function getRemainingAttribute(): int
    {
        return max(0, $this->total_due - $this->amount_paid);
    }

    // Status from what has been paid so far (drafts and cancelled invoices keep theirs).
    public function refreshPaymentStatus(): void
    {
        if (in_array($this->status, ['draft', 'cancelled'], true)) {
            return;
        }

        $allocations = $this->allocations()
            ->whereHas('payment', fn ($q) => $q->where('status', 'completed'))
            ->with('payment:id,payment_date')
            ->get();

        $this->amount_paid = (int) $allocations->sum('amount');
        $this->paid_date = optional($allocations->max(fn ($a) => $a->payment->payment_date))->format('Y-m-d');

        if ($this->amount_paid >= $this->total_due) {
            $this->status = 'paid';
        } elseif ($this->amount_paid > 0) {
            $this->status = 'partially_paid';
        } else {
            $this->status = $this->due_date && $this->due_date->isPast() ? 'overdue' : 'issued';
        }

        $this->save();
    }
}
