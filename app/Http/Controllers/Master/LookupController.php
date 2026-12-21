<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Customer types and meter sizes: /lookup/{group}/...
class LookupController extends Controller
{
    public function index(Request $request)
    {
        $group = $this->group();
        $validated = $request->validate([
            'per_page'  => 'integer|min:1|max:100',
            'keyword'   => 'nullable|string|max:255',
            'is_active' => 'nullable|in:0,1',
        ]);

        $query = Lookup::where('group', $group);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'ilike', "%{$keyword}%")
                    ->orWhere('name_kh', 'ilike', "%{$keyword}%")
                    ->orWhere('name_en', 'ilike', "%{$keyword}%");
            });
        }

        if (isset($validated['is_active'])) {
            $query->where('is_active', $validated['is_active']);
        }

        $query->orderBy('sort_order')->orderBy('id');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Every group at once, for selects and chips (any signed-in user).
    // Inactive rows are included (flagged) so old records still get a label.
    public function options()
    {
        return response()->json([
            'data' => Lookup::orderBy('sort_order')->orderBy('id')
                ->get(['id', 'group', 'code', 'name_kh', 'name_en', 'color', 'is_active'])
                ->makeHidden('is_locked')
                ->groupBy('group'),
        ], 200);
    }

    public function show(Lookup $lookup)
    {
        $group = $this->group();
        abort_unless($lookup->group === $group, 404);

        return response()->json(['data' => $lookup], 200);
    }

    public function store(Request $request)
    {
        $group = $this->group();
        return $this->attempt(function () use ($request, $group) {
            $validated = $request->validate($this->rules($group));
            Lookup::create($validated + ['group' => $group]);

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Lookup $lookup)
    {
        $group = $this->group();
        abort_unless($lookup->group === $group, 404);

        return $this->attempt(function () use ($request, $group, $lookup) {
            $validated = $request->validate($this->rules($group, $lookup));
            // The code is what records store: it can't change once used.
            if ($validated['code'] !== $lookup->code && ($lookup->is_locked || $this->inUse($lookup))) {
                throw ValidationException::withMessages(['code' => 'This code is in use and cannot be changed.']);
            }
            if ($lookup->is_locked) {
                $validated['is_active'] = true;
            }
            $lookup->update($validated);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function toggleStatus(Lookup $lookup)
    {
        $group = $this->group();
        abort_unless($lookup->group === $group, 404);

        if ($lookup->is_locked) {
            return response()->json(['error' => 'This one is used by the system and must stay on.'], 422);
        }

        return $this->attempt(function () use ($lookup) {
            $lookup->update(['is_active' => !$lookup->is_active]);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(Lookup $lookup)
    {
        $group = $this->group();
        abort_unless($lookup->group === $group, 404);

        if ($lookup->is_locked) {
            return response()->json(['error' => 'This one is used by the system and cannot be deleted.'], 422);
        }
        if ($this->inUse($lookup)) {
            return response()->json(['error' => 'This record is in use and cannot be deleted. Turn it off instead.'], 422);
        }

        return $this->attempt(function () use ($lookup) {
            $lookup->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    // The list a route serves (set as a route default in routes/api/lookup.php).
    private function group(): string
    {
        return request()->route('group');
    }

    private function inUse(Lookup $lookup): bool
    {
        if ($lookup->group === 'customer_type') {
            return DB::table('customers')->where('customer_type', $lookup->code)->exists()
                || DB::table('tariffs')->where('customer_type', $lookup->code)->exists();
        }

        if ($lookup->group === 'request_type') {
            return DB::table('service_requests')->where('request_type', $lookup->code)->exists();
        }

        if ($lookup->group === 'reading_type') {
            return DB::table('meter_readings')->where('reading_type', $lookup->code)->exists();
        }

        if ($lookup->group === 'meter_size') {
            $size = strtolower(preg_replace('/\s+/', '', $lookup->code));

            return DB::table('meters')->whereRaw("lower(regexp_replace(meter_size, '\\s', '', 'g')) = ?", [$size])->exists()
                || DB::table('tariffs')->whereNotNull('meter_sizes')
                    ->whereRaw("exists (select 1 from json_array_elements_text(meter_sizes) s where lower(regexp_replace(s, '\\s', '', 'g')) = ?)", [$size])
                    ->exists();
        }

        return false;
    }

    private function rules(string $group, ?Lookup $lookup = null): array
    {
        return [
            'code'       => ['required', 'string', 'max:40', Rule::unique('lookups', 'code')->where('group', $group)->ignore($lookup?->id)],
            'name_kh'    => 'required|string|max:100',
            'name_en'    => 'nullable|string|max:100',
            'color'      => 'nullable|string|max:20',
            'is_active'  => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ];
    }
}
