<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Branch;
use App\Support\CurrentBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page' => 'integer|min:1|max:100',
            'keyword'  => 'nullable|string|max:255',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = Branch::query()->withCount(['zones', 'employees']);

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'ilike', "%{$keyword}%")
                    ->orWhere('name_kh', 'ilike', "%{$keyword}%")
                    ->orWhere('name_en', 'ilike', "%{$keyword}%");
            });
        }

        $query->orderBy('sort_order')->orderBy('code');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Select options and the branch switcher: a branch user only gets theirs.
    public function options()
    {
        $branches = Branch::query()
            ->when(CurrentBranch::locked(), fn ($q) => $q->whereKey(CurrentBranch::allowedIds()))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get(['id', 'code', 'name_kh', 'name_en'])
            ->map(fn (Branch $b) => [
                'id'      => $b->id,
                'code'    => $b->code,
                'name_kh' => $b->name_kh,
                'name_en' => $b->name_en,
                'title'   => $b->name_kh,
            ]);

        return response()->json([
            'data'    => $branches,
            'current' => CurrentBranch::id(),
            'locked'  => CurrentBranch::locked(),
            // A user of several branches can still switch between theirs.
            'switchable' => !CurrentBranch::locked() || count(CurrentBranch::allowedIds()) > 1,
        ], 200);
    }

    public function show(Branch $branch)
    {
        return response()->json(['data' => $branch->loadCount(['zones', 'employees'])], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $branch = new Branch(collect($request->validate($this->rules()))->except(['logo', 'remove_logo'])->all());
            $this->saveLogo($request, $branch);
            $branch->save();

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Branch $branch)
    {
        return $this->attempt(function () use ($request, $branch) {
            $validated = $request->validate($this->rules($branch));
            $this->saveLogo($request, $branch);
            $branch->fill(collect($validated)->except(['logo', 'remove_logo'])->all())->save();

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function toggleStatus(Branch $branch)
    {
        return $this->attempt(function () use ($branch) {
            $branch->update(['is_active' => !$branch->is_active]);

            return response()->json(['message' => 'Status updated', 'is_active' => $branch->is_active], 200);
        }, 'Failed to update status');
    }

    // Refused (record in use) while anything still belongs to the branch.
    public function destroy(Branch $branch)
    {
        return $this->attempt(function () use ($branch) {
            $branch->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    // A new logo replaces the old one; remove_logo goes back to the company's.
    private function saveLogo(Request $request, Branch $branch): void
    {
        if (! $request->hasFile('logo') && ! $request->boolean('remove_logo')) {
            return;
        }
        if ($branch->logo_path) {
            Storage::disk('public')->delete($branch->logo_path);
        }
        $branch->logo_path = $request->hasFile('logo') ? $request->file('logo')->store('branches', 'public') : null;
    }

    private function rules(?Branch $branch = null): array
    {
        return [
            'code'           => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'name_kh'        => 'required|string|max:200',
            'name_en'        => 'nullable|string|max:200',
            'phones'         => 'nullable|string|max:200',
            'invoice_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('branches', 'invoice_prefix')->ignore($branch?->id)],
            'receipt_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('branches', 'receipt_prefix')->ignore($branch?->id)],
            'due_days'          => 'nullable|integer|min:0|max:365',   // empty = the company's
            'invoice_notes_kh'  => 'nullable|string',                  // empty = the company's
            'is_active'      => 'boolean',
            'sort_order'     => 'nullable|integer|min:0',
            'logo'           => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:5000',   // empty = the company's
            'remove_logo'    => 'nullable|boolean',
        ] + Branch::addressRules(request()->all());
    }
}
