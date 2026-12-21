<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\PaymentChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PaymentChannelController extends Controller
{
    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate([
            'per_page'          => 'integer|min:1|max:100',
            'keyword'           => 'nullable|string|max:255',
            'is_active'         => 'nullable|in:0,1',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = PaymentChannel::query();

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'ilike', "%{$keyword}%")
                    ->orWhere('name', 'ilike', "%{$keyword}%");
            });
        }

        if (isset($validated['is_active'])) {
            $query->where('is_active', $validated['is_active']);
        }

        $query->orderBy('sort_order')->orderBy('id');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    public function options()
    {
        return response()->json([
            'data' => PaymentChannel::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'code', 'name', 'logo_path', 'show_on_invoice']),
        ], 200);
    }

    public function show(PaymentChannel $paymentChannel)
    {
        return response()->json(['data' => $paymentChannel], 200);
    }

    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $request->validate($this->rules());

            $channel = new PaymentChannel(collect($validated)->except(['logo', 'remove_logo'])->all());
            if ($request->hasFile('logo')) {
                $channel->logo_path = $request->file('logo')->store('payment-channels', 'public');
            }
            $channel->save();

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    // POST (multipart) so the logo can be uploaded with the form.
    public function update(Request $request, PaymentChannel $paymentChannel)
    {
        return $this->attempt(function () use ($request, $paymentChannel) {
            $validated = $request->validate($this->rules($paymentChannel));

            if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
                if ($paymentChannel->logo_path) {
                    Storage::disk('public')->delete($paymentChannel->logo_path);
                }
                $paymentChannel->logo_path = $request->hasFile('logo')
                    ? $request->file('logo')->store('payment-channels', 'public')
                    : null;
            }

            $paymentChannel->fill(collect($validated)->except(['logo', 'remove_logo'])->all())->save();

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function toggleStatus(PaymentChannel $paymentChannel)
    {
        return $this->attempt(function () use ($paymentChannel) {
            $paymentChannel->update(['is_active' => !$paymentChannel->is_active]);

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    public function destroy(PaymentChannel $paymentChannel)
    {
        return $this->attempt(function () use ($paymentChannel) {
            $logo = $paymentChannel->logo_path;
            $paymentChannel->delete();
            if ($logo) {
                Storage::disk('public')->delete($logo);
            }

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    private function rules(?PaymentChannel $channel = null): array
    {
        return [
            'code'              => ['required', 'string', 'max:20', Rule::unique('payment_channels', 'code')->ignore($channel?->id)],
            'name'              => 'required|string|max:100',
            'show_on_invoice'   => 'nullable|boolean',
            'is_active'         => 'nullable|boolean',
            'sort_order'        => 'nullable|integer|min:0|max:255',
            'logo'              => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:5000',
            'remove_logo'       => 'nullable|boolean',
        ];
    }
}
