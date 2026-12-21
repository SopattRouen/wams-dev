<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'sort_direction'    => 'in:asc,desc',
            'parent_id'         => 'nullable|integer|exists:zones,id',
        ] + \App\Support\ZoneFilter::rules());

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Zone::query()
            ->with(['parent:id,code,name', 'branch:id,code,name_kh'])
            ->withCount(['children', 'connections']);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'ilike', "%{$keyword}%")
                    ->orWhere('name', 'ilike', "%{$keyword}%");
            });
        }

        if (!empty($validated['parent_id'])) {
            $query->where('parent_id', $validated['parent_id']);
        }

        // Zones picked: those zones and their sub-zones; else a branch's zones.
        if (($zoneIds = \App\Support\ZoneFilter::ids($validated)) !== null) {
            $query->whereIn('zones.id', $zoneIds);
        }

        $query->orderBy('code', $validated['sort_direction'] ?? 'asc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Select options: id, code, name (and the printed label).
    public function options()
    {
        $zones = Zone::with('parent:id,code')
            ->orderBy('code')
            ->get(['id', 'branch_id', 'parent_id', 'code', 'name'])
            ->map(fn (Zone $zone) => [
                'id'        => $zone->id,
                'branch_id' => $zone->branch_id,
                'parent_id' => $zone->parent_id,
                'code'      => $zone->code,
                'name'      => $zone->name,
                'label'     => $zone->label,
                'title'     => "{$zone->code} - {$zone->name}",
            ]);

        return response()->json(['data' => $zones], 200);
    }

    public function show(Zone $zone)
    {
        $zone->load(['parent:id,code,name', 'branch:id,code,name_kh', 'children:id,parent_id,code,name'])
            ->loadCount('connections');

        return response()->json(['data' => $zone], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $this->withParentBranch($request->validate($this->rules()));
            Zone::create($validated);

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Zone $zone)
    {
        return $this->attempt(function () use ($request, $zone) {
            $validated = $request->validate($this->rules($zone));

            // A zone can't sit under itself or one of its own sub-zones.
            if (!empty($validated['parent_id']) && $this->isSelfOrDescendant($zone, (int) $validated['parent_id'])) {
                return response()->json(['errors' => ['parent_id' => ['A zone cannot be placed under itself.']]], 422);
            }

            $zone->update($this->withParentBranch($validated));

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(Zone $zone)
    {
        return $this->attempt(function () use ($zone) {
            $zone->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    // A sub-zone is always in its parent's branch.
    private function withParentBranch(array $validated): array
    {
        if (!empty($validated['parent_id'])) {
            $validated['branch_id'] = Zone::withoutGlobalScope('branch')->find($validated['parent_id'])?->branch_id ?? ($validated['branch_id'] ?? null);
        }

        return $validated;
    }

    private function rules(?Zone $zone = null): array
    {
        return [
            // A sub-zone takes its parent's branch, so only a main zone needs one.
            'branch_id'     => [Rule::requiredIf(!\App\Support\CurrentBranch::id() && !request()->filled('parent_id')), 'nullable', 'integer', 'exists:branches,id'],
            'parent_id'     => 'nullable|integer|exists:zones,id',
            'code'          => ['required', 'string', 'max:20', Rule::unique('zones', 'code')->ignore($zone?->id)],
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string',
        ];
    }

    private function isSelfOrDescendant(Zone $zone, int $candidateId): bool
    {
        $current = Zone::find($candidateId);
        while ($current) {
            if ($current->id === $zone->id) {
                return true;
            }
            $current = $current->parent_id ? Zone::find($current->parent_id) : null;
        }

        return false;
    }
}
