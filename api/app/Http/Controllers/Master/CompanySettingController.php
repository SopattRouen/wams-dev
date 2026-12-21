<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\CompanySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanySettingController extends Controller
{
    public function show()
    {
        return response()->json([
            'data' => CompanySetting::current(),
        ], 200);
    }

    // POST (multipart) so the logo can be uploaded with the form.
    public function update(Request $request)
    {
        return $this->attempt(function () use ($request) {
            //:::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name_kh'           => 'required|string|max:255',
                'name_en'           => 'nullable|string|max:255',
                'phones'            => 'nullable|string|max:255',
                'invoice_prefix'    => 'nullable|string|max:10', // old fallback: each branch has its own
                'invoice_notes_kh'  => 'nullable|string',
                'due_days'          => 'required|integer|min:0|max:365',
                'logo'              => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:5000',
                'remove_logo'       => 'nullable|boolean',
            ] + CompanySetting::addressRules($request->all()));

            $setting = CompanySetting::current();

            //:::::::::::::::::::::::::::::::::::: LOGO
            if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
                if ($setting->logo_path) {
                    Storage::disk('public')->delete($setting->logo_path);
                }
                $setting->logo_path = $request->hasFile('logo')
                    ? $request->file('logo')->store('company', 'public')
                    : null;
            }

            //:::::::::::::::::::::::::::::::::::: UPDATE
            unset($validated['logo'], $validated['remove_logo']);
            $setting->fill($validated)->save();

            return response()->json(['message' => 'Updated successfully', 'data' => $setting], 200);
        }, 'Failed to update');
    }
}
