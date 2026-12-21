<?php

namespace App\Models\Customer;

use App\Support\CurrentBranch;
use App\Traits\HasAddress;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasAddress, HasFactory, HasUuid, LogsActivity, SoftDeletes;

    protected $table = 'customers';

    // Visible in a branch when it is the customer's home branch or the
    // customer has a connection there (customers are company-wide).
    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if ($id = CurrentBranch::id()) {
                $query->where(fn ($q) => $q->where('customers.branch_id', $id)->orWhereHas('connections'));
            }
        });

        static::creating(function ($customer) {
            if (empty($customer->branch_id) && ($id = CurrentBranch::id())) {
                $customer->branch_id = $id;
            }
        });
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Master\Branch::class);
    }

    protected $fillable = [
        'branch_id',
        'customer_code',
        'full_name',
        'full_name_en',
        'customer_type',
        'national_id',
        'phone',
        'village',
        'commune',
        'district',
        'province',
        'status',
    ];

    public function connections()
    {
        return $this->hasMany(Connection::class);
    }

    public function invoices()
    {
        return $this->hasMany(\App\Models\Billing\Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(\App\Models\Billing\Payment::class);
    }
}
