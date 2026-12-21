<?php

namespace App\Support;

use App\Models\Master\Zone;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The branch / zones filter of the billing screens (meter readings,
 * invoices: list, generate, issue, unissue, print):
 *   branch_id   one branch (empty = every branch, or the user's own)
 *   zone_ids[]  some zones, each with its sub-zones (empty = every zone of the branch)
 *   zone_id     one zone (older clients)
 */
class ZoneFilter
{
    public static function rules(): array
    {
        return [
            'branch_id'         => 'nullable|integer|exists:branches,id',
            'zone_ids'          => 'nullable|array',
            'zone_ids.*'        => 'integer|exists:zones,id',
            'zone_id'           => 'nullable|integer|exists:zones,id',
        ];
    }

    // The zone ids to keep; null = no limit (all zones). An empty result
    // matches nothing, unless $mustHaveZone, where it is an error.
    public static function ids(array $validated, bool $mustHaveZone = false): ?Collection
    {
        $picked = array_values(array_unique(array_filter($validated['zone_ids'] ?? [($validated['zone_id'] ?? null)])));
        $branchId = $validated['branch_id'] ?? null;

        if (empty($picked) && !$branchId) {
            return null;
        }

        $zones = Zone::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when(!empty($picked), fn ($q) => $q->where(fn ($z) => $z->whereIn('id', $picked)->orWhereIn('parent_id', $picked)))
            ->pluck('id');

        if (!empty($picked) && $zones->intersect($picked)->count() !== count($picked)) {
            throw ValidationException::withMessages(['zone_ids' => 'A zone picked is not in this branch.']);
        }
        if ($mustHaveZone && $zones->isEmpty()) {
            throw ValidationException::withMessages(['zone_ids' => 'This branch has no zone.']);
        }

        return $zones;
    }

    // For a report header: ["Branch …", "Zones DI, DII"] (current branch when none picked).
    public static function labels(array $validated): array
    {
        $parts = [];
        $branch = !empty($validated['branch_id'])
            ? \App\Models\Master\Branch::find($validated['branch_id'])
            : CurrentBranch::branch();
        if ($branch) {
            $parts[] = __('Branch') . ' ' . $branch->name_kh;
        }
        $picked = array_filter($validated['zone_ids'] ?? [($validated['zone_id'] ?? null)]);
        if (!empty($picked)) {
            $codes = Zone::withoutGlobalScope('branch')->whereIn('id', $picked)->orderBy('code')->pluck('code');
            $parts[] = __($codes->count() > 1 ? 'Zones' : 'Zone') . ' ' . $codes->implode(', ');
        }

        return $parts;
    }
}
