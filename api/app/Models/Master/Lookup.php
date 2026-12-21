<?php

namespace App\Models\Master;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

// A row of a small Master-data list (customer types, meter sizes).
class Lookup extends Model
{
    use HasUuid, LogsActivity;

    public const GROUPS = ['customer_type', 'meter_size', 'reading_type', 'request_type'];

    // Codes the app itself relies on (defaults): they can be renamed and
    // recoloured, but not deleted, re-coded or turned off.
    public const LOCKED = [
        'customer_type' => ['residential'],
        'reading_type' => ['actual'],
    ];

    protected $table = 'lookups';

    protected $fillable = [
        'group',
        'code',
        'name_kh',
        'name_en',
        'color',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['is_locked'];

    public function getIsLockedAttribute(): bool
    {
        return in_array($this->code, self::LOCKED[$this->group] ?? [], true);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    // Codes allowed for a field (validation). Inactive ones stay valid so old
    // records can still be saved.
    public static function codes(string $group): array
    {
        return self::where('group', $group)->pluck('code')->all();
    }
}
