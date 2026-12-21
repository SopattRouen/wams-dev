<?php

namespace App\Models\Billing;

use App\Models\Customer\Customer;
use App\Models\Master\Employee;
use App\Models\Master\PaymentChannel;
use App\Traits\BelongsToBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory, HasUuid, LogsActivity, BelongsToBranch;

    protected $table = 'payments';

    protected $fillable = [
        'branch_id',
        'receipt_number',
        'customer_id',
        'payment_channel_id',
        'amount',
        'payment_date',
        'reference_number',
        'received_by',
        'entered_by',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'payment_date' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function paymentChannel()
    {
        return $this->belongsTo(PaymentChannel::class);
    }

    public function receiver()
    {
        return $this->belongsTo(Employee::class, 'received_by');
    }

    // The account that received the payment (set from the login).
    public function enteredByUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'entered_by');
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
