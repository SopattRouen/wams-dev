<?php

namespace App\Models\Master;

use App\Traits\HasAddress;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// A branch of the company: its own address / phones on printed invoices and
// receipts, and its own invoice / receipt number prefixes.
class Branch extends Model
{
    use HasAddress, HasFactory, HasUuid, LogsActivity;

    protected $table = 'branches';

    protected $fillable = [
        'code',
        'name_kh',
        'name_en',
        'address_kh',
        'phones',
        'invoice_prefix',
        'receipt_prefix',
        'due_days',
        'invoice_notes_kh',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
        'due_days'   => 'integer',
    ];

    public function zones()
    {
        return $this->hasMany(Zone::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
