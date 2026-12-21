<?php

namespace App\Models\Master;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TariffBlock extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    protected $table = 'tariff_blocks';

    protected $fillable = [
        'tariff_id',
        'from_m3',
        'to_m3',
        'rate',
    ];

    protected function casts(): array
    {
        return [
            'from_m3' => 'integer',
            'to_m3' => 'integer',
            'rate' => 'integer',
        ];
    }

    public function tariff()
    {
        return $this->belongsTo(Tariff::class);
    }
}
