<?php

namespace App\Models\Master;

use App\Traits\HasAddress;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Single-row table: the utility's name, address and invoice defaults.
class CompanySetting extends Model
{
    use HasAddress, HasFactory, HasUuid, LogsActivity;

    protected $table = 'company_settings';

    protected $fillable = [
        'name_kh',
        'name_en',
        'address_kh',
        'phones',
        'logo_path',
        'invoice_prefix',
        'invoice_notes_kh',
        'due_days',
    ];

    protected function casts(): array
    {
        return [
            'due_days' => 'integer',
        ];
    }

    // The one settings row (created on first use).
    public static function current(): self
    {
        return static::query()->first() ?? static::create(['name_kh' => config('app.name', 'WAMS')]);
    }
}
