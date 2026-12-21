<?php

namespace App\Models\Billing;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    protected $table = 'invoice_items';

    protected $fillable = [
        'invoice_id',
        'item_type',
        'description',
        'from_m3',
        'to_m3',
        'quantity',
        'rate',
        'amount',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'from_m3' => 'integer',
            'to_m3' => 'integer',
            'quantity' => 'integer',
            'rate' => 'integer',
            'amount' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
