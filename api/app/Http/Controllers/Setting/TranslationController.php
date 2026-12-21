<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Translation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Facades\JWTAuth;

// Fixed Class Name to match Routes
class TranslationController extends Controller
{
    // =====================================================
    // LANGUAGE
    // =====================================================

    public function listLanguage(Request $request)
    {
        try {
            // Validation
            $validated = $request->validate([
                'per_page'       => 'integer|min:1|max:100',
                'keyword'        => 'nullable|string|max:255',
                'sort_direction' => 'in:asc,desc',
                'is_active'      => 'nullable|in:0,1',
            ]);

            $perPage       = $validated['per_page'] ?? 10;
            $keyword       = $validated['keyword'] ?? null;
            $sortDirection = $validated['sort_direction'] ?? 'desc';
            $isActive      = $validated['is_active'] ?? null;

            // Query Building
            $query = Language::query()->withCount('translations');

            if ($keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('code', 'like', "%{$keyword}%")
                      ->orWhere('title', 'like', "%{$keyword}%");
                });
            }

            if (!is_null($isActive)) {
                $query->where('is_active', $isActive);
            }

            $query->orderBy('created_at', $sortDirection);
            $languages = $query->paginate($perPage);

            return response()->json([
                'data' => $languages->items(),
                'meta' => [
                    'current_page' => $languages->currentPage(),
                    'per_page'     => $languages->perPage(),
                    'total'        => $languages->total(),
                    'last_page'    => $languages->lastPage(),
                ],
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error in listLanguage', ['message' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    //create language with optional cloning of translations from another language
    public function createLanguage(Request $request)
    {
        try {
            $validated = $request->validate([
                'code'                   => 'required|string|max:10|unique:language,code,NULL,id,deleted_at,NULL',
                'title'                  => 'required|string|max:100',
                'flag'                   => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
                'clone_from_language_id' => 'nullable|integer|exists:language,id',
            ]);

            DB::beginTransaction();
            $user = JWTAuth::parseToken()->authenticate();

            $flagPath = null;
            if ($request->hasFile('flag')) {
                $flagPath = $request->file('flag')->store('flags', 'public');
            }

            $language = Language::create([
                'code'       => $validated['code'],
                'title'      => $validated['title'],
                'flag'       => $flagPath,
                'created_by' => $user->id,
            ]);

            if (!empty($validated['clone_from_language_id'])) {
                $sourceLanguage = Language::find($validated['clone_from_language_id']);

                if ($sourceLanguage) {
                    $sourceTranslations = Translation::where('language_id', $sourceLanguage->id)->get();

                    foreach ($sourceTranslations as $trans) {
                        Translation::create([
                            'language_id' => $language->id,
                            'key'         => $trans->key,
                            'value'       => $trans->value,
                            'created_by'  => $user->id,
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Created successfully',
                'data'    => $language,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Failed to create'], 500);
        }
    }
    // Create or update a translation for multiple languages at once (Global Create)
    public function upsertGlobalTranslation(Request $request)
    {
        try {
            $validated = $request->validate([
                'key'         => 'required|string|max:255',
                'values'      => 'required|array|min:1',
                'values.*'    => 'required|string',
            ]);

            // Ensure all keys in values are valid language IDs
            $languageIds = array_map('intval', array_keys($validated['values']));
            $existingIds = Language::whereIn('id', $languageIds)->pluck('id')->toArray();

            if (empty($existingIds)) {
                return response()->json([
                    'success' => false,
                    'errors'  => ['values' => ['No valid languages found.']],
                ], 422);
            }

            DB::beginTransaction();
            $user = JWTAuth::parseToken()->authenticate();

            foreach ($validated['values'] as $langId => $value) {
                $langId = (int) $langId;
                if (!in_array($langId, $existingIds)) continue;

                $translation = Translation::where('language_id', $langId)
                    ->where('key', $validated['key'])
                    ->withTrashed()
                    ->first();

                if ($translation) {
                    if ($translation->trashed()) {
                        $translation->restore();
                        $translation->update([
                            'value'      => $value,
                            'deleted_by' => null,
                            'updated_by' => $user->id,
                        ]);
                    } else {
                        $translation->update([
                            'value'      => $value,
                            'updated_by' => $user->id,
                        ]);
                    }
                } else {
                    Translation::create([
                        'language_id' => $langId,
                        'key'         => $validated['key'],
                        'value'       => $value,
                        'created_by'  => $user->id,
                    ]);
                }
            }

            DB::commit();

            return response()->json(['message' => 'Translation created successfully for selected languages.']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Failed to create global translation'], 500);
        }
    }

    public function updateLanguage(Request $request, Language $language)
    {
        try {
            $validated = $request->validate([
                'code'  => 'required|string|max:10|unique:language,code,' . $language->id . ',id,deleted_at,NULL',
                'title' => 'required|string|max:100',
                'flag'  => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            ]);

            $user = JWTAuth::parseToken()->authenticate();

            $data = [
                'code'       => $validated['code'],
                'title'      => $validated['title'],
                'updated_by' => $user->id,
            ];

            if ($request->hasFile('flag')) {
                if ($language->flag) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($language->flag);
                }
                $data['flag'] = $request->file('flag')->store('flags', 'public');
            }

            $language->update($data);

            return response()->json(['message' => 'Updated successfully']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(['error' => 'Failed to update'], 500);
        }
    }

    public function toggleLanguage(Language $language)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            $language->update([
                'is_active'  => !$language->is_active,
                'updated_by' => $user->id,
            ]);
            return response()->json(['message' => 'Updated successfully']);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(['error' => 'Failed to update'], 500);
        }
    }

    public function deleteLanguage(Language $language)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            $language->update(['deleted_by' => $user->id]);
            $language->delete();
            return response()->json(['message' => 'Deleted successfully']);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(['error' => 'Failed to delete'], 500);
        }
    }

    // =====================================================
    // TRANSLATION
    // =====================================================

    public function listTranslation(Request $request, Language $language)
    {
        $validated = $request->validate([
            'per_page' => 'integer|min:1|max:500',
            'keyword'  => 'nullable|string|max:255',
        ]);

        $perPage = $validated['per_page'] ?? 50;
        $keyword = $validated['keyword'] ?? null;
        $query = $language->translations();

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('key', 'like', "%{$keyword}%")
                    ->orWhere('value', 'like', "%{$keyword}%");
            });
        }

        $query->orderBy('key', 'asc');
        $translations = $query->paginate($perPage);

        return response()->json([
            'data' => $translations->items(),
            'meta' => [
                'current_page' => $translations->currentPage(),
                'per_page'     => $translations->perPage(),
                'total'        => $translations->total(),
                'last_page'    => $translations->lastPage(),
            ],
        ], 200);
    }

    public function upsertTranslation(Request $request, Language $language)
    {
        try {
            $validated = $request->validate([
                'translations'   => 'required|array|min:1',
                'translations.*' => 'required|string',
            ]);

            DB::beginTransaction();
            $user = JWTAuth::parseToken()->authenticate();

            foreach ($validated['translations'] as $key => $value) {
                $translation = Translation::where('language_id', $language->id)
                    ->where('key', $key)
                    ->withTrashed()
                    ->first();

                if ($translation) {
                    if ($translation->trashed()) {
                        $translation->restore();
                        $translation->update(['value' => $value, 'deleted_by' => null, 'updated_by' => $user->id]);
                    } else {
                        $translation->update(['value' => $value, 'updated_by' => $user->id]);
                    }
                } else {
                    Translation::create([
                        'language_id' => $language->id,
                        'key'         => $key,
                        'value'       => $value,
                        'created_by'  => $user->id,
                    ]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Created successfully']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Failed to create'], 500);
        }
    }

    public function deleteTranslation(Translation $translation)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            $translation->update(['deleted_by' => $user->id]);
            $translation->delete();
            return response()->json(['message' => 'Deleted successfully']);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(['error' => 'Failed to delete'], 500);
        }
    }

    // Export translations to Excel file
    public function exportTranslations(Request $request)
    {
        try {
            $validated = $request->validate([
                'languages'   => 'nullable|array',
                'languages.*' => 'integer|exists:language,id',
            ]);

            if (!empty($validated['languages'])) {
                $languages = Language::whereIn('id', $validated['languages'])->get();
            } else {
                $languages = Language::where('is_active', true)->get();
            }

            if ($languages->isEmpty()) {
                return response()->json(['error' => 'No languages found'], 422);
            }

            $allKeys = Translation::whereIn('language_id', $languages->pluck('id'))
                ->whereNull('deleted_at')
                ->distinct()
                ->pluck('key')
                ->sort()
                ->values()
                ->toArray();

            $translationMap = [];
            foreach ($languages as $lang) {
                $translations = Translation::where('language_id', $lang->id)
                    ->whereNull('deleted_at')
                    ->pluck('value', 'key')
                    ->toArray();

                foreach ($translations as $key => $value) {
                    $translationMap[$key][$lang->code] = $value;
                }
            }

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Translations');

            $langCodes = $languages->pluck('code')->toArray();
            $headers = array_merge(['key'], $langCodes);

            foreach ($headers as $colIndex => $header) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $cell = $sheet->getCell($colLetter . '1');
                $cell->setValue($header);
                $cell->getStyle()->getFont()->setBold(true);
                $cell->getStyle()->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('D9E1F2');
            }

            $rowIndex = 2;
            foreach ($allKeys as $key) {
                $sheet->getCell('A' . $rowIndex)->setValue($key);
                foreach ($langCodes as $colOffset => $code) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colOffset + 2);
                    $value = $translationMap[$key][$code] ?? '';
                    $sheet->getCell($colLetter . $rowIndex)->setValue($value);
                }
                $rowIndex++;
            }

            foreach (range(0, count($headers) - 1) as $colIndex) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $fileName = 'translations_' . date('Y-m-d_His') . '.xlsx';
            $tempPath = storage_path('app/temp/' . $fileName);

            if (!is_dir(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0755, true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save($tempPath);

            return response()->download($tempPath, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error('Export translations error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Failed to export: ' . $e->getMessage()], 500);
        }
    }

    public function importTranslations(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:xlsx,xls|max:10240',
            ]);

            $user = JWTAuth::parseToken()->authenticate();
            $file = $request->file('file');

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows)) {
                return response()->json(['error' => 'File is empty'], 422);
            }

            $headerRow = array_shift($rows);
            $headerRow = array_map('trim', $headerRow);

            $keyCol = null;
            foreach ($headerRow as $col => $header) {
                if (strtolower(trim($header)) === 'key') {
                    $keyCol = $col;
                    break;
                }
            }

            if ($keyCol === null) {
                return response()->json([
                    'error' => 'Missing "key" column in the first row. Expected format: key | en | kh | fr | ...',
                ], 422);
            }

            $langColumns = [];
            foreach ($headerRow as $col => $header) {
                if ($col === $keyCol) continue;
                $code = strtolower(trim($header));
                if (empty($code)) continue;
                $language = Language::where('code', $code)->first();
                if ($language) {
                    $langColumns[$col] = $language;
                }
            }

            if (empty($langColumns)) {
                return response()->json([
                    'error' => 'No matching language codes found in headers.',
                ], 422);
            }

            DB::beginTransaction();
            $imported = 0;
            $skipped = 0;

            foreach ($rows as $row) {
                $key = trim($row[$keyCol] ?? '');
                if (empty($key)) { $skipped++; continue; }

                foreach ($langColumns as $col => $language) {
                    $value = trim($row[$col] ?? '');
                    if ($value === '') continue;

                    $translation = Translation::where('language_id', $language->id)
                        ->where('key', $key)
                        ->withTrashed()
                        ->first();

                    if ($translation) {
                        if ($translation->trashed()) {
                            $translation->restore();
                            $translation->update(['value' => $value, 'deleted_by' => null, 'updated_by' => $user->id]);
                        } else {
                            $translation->update(['value' => $value, 'updated_by' => $user->id]);
                        }
                    } else {
                        Translation::create([
                            'language_id' => $language->id,
                            'key'         => $key,
                            'value'       => $value,
                            'created_by'  => $user->id,
                        ]);
                    }
                    $imported++;
                }
            }

            DB::commit();

            return response()->json([
                'message'  => "Import completed. {$imported} translation(s) imported, {$skipped} row(s) skipped.",
                'imported' => $imported,
                'skipped'  => $skipped,
            ]);

        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import translations error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to import: ' . $e->getMessage()], 500);
        }
    }

    // Import translations from a JSON payload shaped as:
    // { "<language_code>": [ { "key": "...", "value": "..." }, ... ], ... }
    // Shared by validateJsonImport (dry run) and importJson (persists).
    private function parseJsonImportPayload(Request $request)
    {
        // Read the raw JSON body rather than $request->all() — the auth
        // middleware merges an `auth_user` field onto every request, which
        // would otherwise be mistaken for a language code here.
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload) || empty($payload)) {
            return [null, null, [
                '_' => ['Invalid JSON. Expected an object of { "<language_code>": [ { "key": ..., "value": ... } ] }.'],
            ]];
        }

        $languages = Language::whereIn('code', array_keys($payload))->get()->keyBy('code');
        $errors    = [];
        $parsed    = [];

        foreach ($payload as $code => $entries) {
            if (!is_array($entries)) {
                $errors[$code] = ["\"{$code}\" must be an array of { \"key\", \"value\" } objects."];
                continue;
            }

            $language = $languages->get($code);
            if (!$language) {
                $errors[$code] = ["Unknown language code \"{$code}\". Create this language first."];
                continue;
            }

            $rowErrors = [];
            $entryMap  = [];

            foreach ($entries as $i => $entry) {
                $key   = is_array($entry) ? trim((string) ($entry['key'] ?? '')) : '';
                $value = is_array($entry) ? trim((string) ($entry['value'] ?? '')) : '';

                if ($key === '' || $value === '') {
                    $rowErrors[] = 'Row ' . ($i + 1) . ' is missing "key" or "value".';
                    continue;
                }
                if (isset($entryMap[$key])) {
                    $rowErrors[] = "Duplicate key \"{$key}\" in \"{$code}\".";
                    continue;
                }
                $entryMap[$key] = $value;
            }

            if (!empty($rowErrors)) {
                $errors[$code] = $rowErrors;
                continue;
            }

            $parsed[$code] = ['language' => $language, 'entries' => $entryMap];
        }

        if (!empty($errors)) {
            return [null, null, $errors];
        }

        return [$parsed, $languages, null];
    }

    // Validate a JSON import payload without persisting anything, returning
    // per-language counts so the UI can preview what an import would do.
    public function validateJsonImport(Request $request)
    {
        try {
            [$parsed, , $errors] = $this->parseJsonImportPayload($request);

            if ($errors) {
                return response()->json(['success' => false, 'errors' => $errors], 422);
            }

            $summary = [];
            foreach ($parsed as $code => $group) {
                $language = $group['language'];
                $keys     = array_keys($group['entries']);

                $existingActiveKeys = Translation::where('language_id', $language->id)
                    ->whereIn('key', $keys)
                    ->pluck('key')
                    ->flip();

                $skip = $existingActiveKeys->count();
                $new  = count($keys) - $skip;

                $summary[] = [
                    'code'     => $code,
                    'language' => $language->title,
                    'total'    => count($keys),
                    'new'      => $new,
                    'skip'     => $skip,
                ];
            }

            return response()->json(['data' => $summary]);
        } catch (\Exception $e) {
            Log::error('validateJsonImport error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to validate JSON'], 500);
        }
    }

    // Persist a JSON import payload. Keys that already exist for a language
    // are left untouched (skipped); soft-deleted keys are restored.
    public function importJson(Request $request)
    {
        try {
            [$parsed, , $errors] = $this->parseJsonImportPayload($request);

            if ($errors) {
                return response()->json(['success' => false, 'errors' => $errors], 422);
            }

            DB::beginTransaction();
            $user = JWTAuth::parseToken()->authenticate();

            $created = 0;
            $skipped = 0;

            foreach ($parsed as $group) {
                $language = $group['language'];

                $existing = Translation::where('language_id', $language->id)
                    ->withTrashed()
                    ->whereIn('key', array_keys($group['entries']))
                    ->get()
                    ->keyBy('key');

                foreach ($group['entries'] as $key => $value) {
                    $translation = $existing->get($key);

                    if ($translation) {
                        if ($translation->trashed()) {
                            $translation->restore();
                            $translation->update([
                                'value'      => $value,
                                'deleted_by' => null,
                                'updated_by' => $user->id,
                            ]);
                            $created++;
                        } else {
                            $skipped++;
                        }
                        continue;
                    }

                    Translation::create([
                        'language_id' => $language->id,
                        'key'         => $key,
                        'value'       => $value,
                        'created_by'  => $user->id,
                    ]);
                    $created++;
                }
            }

            DB::commit();

            return response()->json([
                'message' => "Import completed. {$created} key(s) created, {$skipped} skipped (already exist).",
                'created' => $created,
                'skipped' => $skipped,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('importJson error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to import: ' . $e->getMessage()], 500);
        }
    }
}
