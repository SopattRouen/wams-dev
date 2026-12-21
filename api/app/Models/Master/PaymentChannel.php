<?php

namespace App\Models\Master;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentChannel extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    protected $table = 'payment_channels';

    protected $fillable = [
        'code',
        'name',
        'logo_path',
        'show_on_invoice',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'show_on_invoice' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
