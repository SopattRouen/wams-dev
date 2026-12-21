<?php

namespace App\Models\Master;

use App\Models\Customer\Connection;
use App\Models\Customer\Meter;
use App\Traits\HasUuid;
use Carbon\Carbon;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    protected $table = 'tariffs';

    protected $fillable = [
        'name',
        'customer_type',
        'branch_id',
        'zone_ids',
        'meter_sizes',
        'meter_rent',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'meter_rent' => 'integer',
            'effective_from' => 'date:Y-m-d',
            'effective_to' => 'date:Y-m-d',
            'is_active' => 'boolean',
            'zone_ids' => 'array',
            'meter_sizes' => 'array',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // "15 mm", "15MM" and "15mm" are the same size.
    public static function normalizeSize(?string $size): string
    {
        return strtolower(preg_replace('/\s+/', '', (string) $size));
    }

    /**
     * The tariff that prices a connection on a date.
     *
     * The connection's own tariff (an override) wins when it has one.
     * Otherwise: the active tariffs for the customer's type in effect on the
     * date, whose branch / zones / meter sizes (each empty = any) fit the
     * connection's branch, zone (or its main zone) and meter size. The most
     * specific one wins: a zone match beats a branch match, either plus a
     * meter-size match beats it without; then the latest effective_from.
     */
    public static function resolveFor(Connection $connection, ?Meter $meter, $date): ?self
    {
        if ($connection->tariff_id) {
            return $connection->tariff;
        }

        $date = Carbon::parse($date)->toDateString();
        $type = $connection->customer?->customer_type;
        $zone = $connection->zone;
        $zoneIds = array_filter([$zone?->id, $zone?->parent_id]);
        $branchId = $zone?->branch_id;
        $size = self::normalizeSize($meter?->meter_size);

        return self::query()
            ->with('blocks')
            ->where('is_active', true)
            ->when($type, fn ($q) => $q->where('customer_type', $type))
            ->whereDate('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date))
            ->get()
            ->filter(function (self $t) use ($branchId, $zoneIds, $size) {
                if ($t->branch_id && $t->branch_id !== $branchId) {
                    return false;
                }
                if (!empty($t->zone_ids) && !array_intersect(array_map('intval', $t->zone_ids), $zoneIds)) {
                    return false;
                }
                if (!empty($t->meter_sizes) && !in_array($size, array_map([self::class, 'normalizeSize'], $t->meter_sizes), true)) {
                    return false;
                }

                return true;
            })
            ->sortByDesc(fn (self $t) => [
                (!empty($t->zone_ids) ? 4 : 0) + ($t->branch_id ? 2 : 0) + (!empty($t->meter_sizes) ? 1 : 0),
                $t->effective_from?->toDateString(),
                $t->id,
            ])
            ->first();
    }

    // Code + name of the zones it is limited to (for lists and details).
    public function getZoneListAttribute(): array
    {
        if (empty($this->zone_ids)) {
            return [];
        }

        return Zone::withoutGlobalScope('branch')->whereIn('id', $this->zone_ids)->orderBy('code')
            ->get(['id', 'code', 'name'])->toArray();
    }

    public function blocks()
    {
        return $this->hasMany(TariffBlock::class)->orderBy('from_m3');
    }

    // Water-usage lines for a consumption, one per block it reaches.
    // e.g. blocks 0-10 @ 2,300 and 10-∞ @ 2,800 with 12 m3 → 10 × 2,300 + 2 × 2,800
    public function priceBlocks(int $consumption): array
    {
        $lines = [];
        foreach ($this->blocks as $block) {
            $upper = $block->to_m3 ?? PHP_INT_MAX;
            $quantity = max(0, min($consumption, $upper) - $block->from_m3);
            if ($quantity <= 0) {
                continue;
            }
            $lines[] = [
                'from_m3'  => $block->from_m3,
                'to_m3'    => min($consumption, $upper),
                'quantity' => $quantity,
                'rate'     => $block->rate,
                'amount'   => $quantity * $block->rate,
            ];
        }

        return $lines;
    }
}
