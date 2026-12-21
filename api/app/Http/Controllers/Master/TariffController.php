<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Tariff;
use App\Support\CurrentBranch;
use App\Models\Master\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TariffController extends Controller
{

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'customer_type'     => ['nullable', Rule::in(Lookup::codes('customer_type'))],
            'is_active'         => 'nullable|in:0,1',
        ] + \App\Support\ZoneFilter::rules());

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Tariff::query()->with(['blocks', 'branch:id,code,name_kh'])->withCount('blocks');

        // A branch user sees the tariffs of their branch and the ones for every branch.
        if ($branchId = CurrentBranch::id()) {
            $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId));
        }

        if (!empty($validated['keyword'])) {
            $query->where('name', 'ilike', "%{$validated['keyword']}%");
        }

        if (!empty($validated['customer_type'])) {
            $query->where('customer_type', $validated['customer_type']);
        }

        if (isset($validated['is_active'])) {
            $query->where('is_active', $validated['is_active']);
        }

        $this->appliesTo($query, $validated);

        $query->orderBy('effective_from', $validated['sort_direction'] ?? 'desc')->orderBy('id', 'desc');

        $page = $query->paginate($validated['per_page'] ?? 10);
        $page->getCollection()->each->append('zone_list');

        return $this->paginated($page);
    }

    // Branch / zones picked: the tariffs that apply there, by the same rule
    // as pricing (Tariff::resolveFor): no branch or that branch, and no
    // zones or one of those zones (with sub-zones, or their main zone).
    private function appliesTo($query, array $validated): void
    {
        $zoneIds = \App\Support\ZoneFilter::ids($validated);
        if ($zoneIds === null) {
            return;
        }

        $zones = \App\Models\Master\Zone::withoutGlobalScope('branch')->whereIn('id', $zoneIds)->get(['id', 'parent_id', 'branch_id']);
        $match = $zones->pluck('id')->merge($zones->pluck('parent_id'))->filter()->unique()->map(fn ($id) => (int) $id)->values()->all();
        $branchIds = $zones->pluck('branch_id')->push($validated['branch_id'] ?? null)->filter()->unique()->values()->all();

        $query->where(fn ($q) => $q->whereNull('tariffs.branch_id')->orWhereIn('tariffs.branch_id', $branchIds ?: [0]));
        $query->where(function ($q) use ($match) {
            $q->whereNull('tariffs.zone_ids')
                ->orWhereRaw('json_array_length(tariffs.zone_ids) = 0');
            if ($match) {
                $q->orWhereRaw(
                    'exists (select 1 from json_array_elements_text(tariffs.zone_ids) as z(id) where z.id::int in (' . implode(',', $match) . '))'
                );
            }
        });
    }

    public function options(Request $request)
    {
        $query = Tariff::where('is_active', true)->orderBy('name');

        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->query('customer_type'));
        }

        return response()->json([
            'data' => $query->get(['id', 'name', 'customer_type', 'meter_rent']),
        ], 200);
    }

    public function show(Tariff $tariff)
    {
        return response()->json(['data' => $tariff->load(['blocks', 'branch:id,code,name_kh'])->append('zone_list')], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $this->validated($request);

            DB::transaction(function () use ($validated) {
                $tariff = Tariff::create(collect($validated)->except('blocks')->all());
                $tariff->blocks()->createMany($validated['blocks']);
            });

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Tariff $tariff)
    {
        return $this->attempt(function () use ($request, $tariff) {
            $validated = $this->validated($request);

            //:::::::::::::::::::::::::::::::::::: UPDATE + REPLACE BLOCKS
            // Issued invoices keep their own copy of the rates (invoice_items),
            // so replacing the blocks never changes an existing invoice.
            DB::transaction(function () use ($validated, $tariff) {
                $tariff->update(collect($validated)->except('blocks')->all());
                $tariff->blocks()->delete();
                $tariff->blocks()->createMany($validated['blocks']);
            });

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function toggleStatus(Tariff $tariff)
    {
        return $this->attempt(function () use ($tariff) {
            $tariff->update(['is_active' => !$tariff->is_active]);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(Tariff $tariff)
    {
        return $this->attempt(function () use ($tariff) {
            $tariff->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:100',
            'customer_type'     => ['required', Rule::in(Lookup::codes('customer_type'))],
            'branch_id'         => 'nullable|integer|exists:branches,id',
            'zone_ids'          => 'nullable|array',
            'zone_ids.*'        => 'integer|exists:zones,id',
            'meter_sizes'       => 'nullable|array',
            'meter_sizes.*'     => ['string', 'max:20', Rule::in(Lookup::codes('meter_size'))],
            'meter_rent'        => 'required|integer|min:0',
            'effective_from'    => 'required|date',
            'effective_to'      => 'nullable|date|after_or_equal:effective_from',
            'is_active'         => 'nullable|boolean',
            'blocks'            => 'required|array|min:1',
            'blocks.*.from_m3'  => 'required|integer|min:0',
            'blocks.*.to_m3'    => 'nullable|integer',
            'blocks.*.rate'     => 'required|integer|min:0',
        ]);

        //:::::::::::::::::::::::::::::::::::: BLOCKS MUST FOLLOW ON
        // Sorted by from_m3: each starts where the previous ends, only the
        // last may be open-ended (to_m3 empty).
        $blocks = collect($validated['blocks'])
            ->map(fn ($b) => [
                'from_m3' => (int) $b['from_m3'],
                'to_m3'   => isset($b['to_m3']) && $b['to_m3'] !== '' ? (int) $b['to_m3'] : null,
                'rate'    => (int) $b['rate'],
            ])
            ->sortBy('from_m3')
            ->values();
        foreach ($blocks as $i => $block) {
            $isLast = $i === $blocks->count() - 1;
            if ($block['to_m3'] === null && !$isLast) {
                throw ValidationException::withMessages(["blocks.{$i}.to_m3" => 'Only the last block can have no upper limit.']);
            }
            if ($block['to_m3'] !== null && $block['to_m3'] <= $block['from_m3']) {
                throw ValidationException::withMessages(["blocks.{$i}.to_m3" => 'The "to" m³ must be greater than the "from" m³.']);
            }
            if ($i > 0 && $block['from_m3'] !== $blocks[$i - 1]['to_m3']) {
                throw ValidationException::withMessages(["blocks.{$i}.from_m3" => 'Each block must start where the previous one ends.']);
            }
        }
        $validated['blocks'] = $blocks->all();

        //:::::::::::::::::::::::::::::::::::: SCOPE (empty = all)
        $validated['zone_ids'] = array_values(array_unique(array_map('intval', $validated['zone_ids'] ?? []))) ?: null;
        $validated['meter_sizes'] = collect($validated['meter_sizes'] ?? [])
            ->map(fn ($s) => trim($s))->filter()->unique(fn ($s) => Tariff::normalizeSize($s))->values()->all() ?: null;
        // A branch user only makes tariffs for their own branch.
        if (CurrentBranch::locked()) {
            $validated['branch_id'] = CurrentBranch::id();
        }
        // Zones must be in the chosen branch.
        if (!empty($validated['branch_id']) && $validated['zone_ids']) {
            $outside = \App\Models\Master\Zone::withoutGlobalScope('branch')->whereIn('id', $validated['zone_ids'])
                ->where('branch_id', '!=', $validated['branch_id'])->exists();
            if ($outside) {
                throw ValidationException::withMessages(['zone_ids' => 'The zones must belong to the selected branch.']);
            }
        }

        return $validated;
    }
}
