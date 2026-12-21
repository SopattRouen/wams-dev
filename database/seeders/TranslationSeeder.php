<?php

namespace Database\Seeders;

use App\Models\Language;
use App\Models\Translation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// The UI languages and their text, from data/translations/{code}.json
// (key => value). Add or change a translation there and re-seed; keys that
// already exist are updated.
class TranslationSeeder extends Seeder
{
    private const LANGUAGES = [
        ['code' => 'en', 'title' => 'English', 'flag' => 'seed/english-flag.svg'],
        ['code' => 'kh', 'title' => 'ខ្មែរ', 'flag' => 'seed/cambodia-flag.svg'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::LANGUAGES as $lang) {
                $language = Language::withTrashed()->firstOrCreate(
                    ['code' => $lang['code']],
                    ['title' => $lang['title'], 'flag' => $lang['flag'], 'is_active' => true, 'created_by' => 1]
                );

                $path = database_path("seeders/data/translations/{$lang['code']}.json");
                $keys = json_decode(file_get_contents($path), true);

                // Only add keys that are missing — never overwrite a value that
                // already exists, so edits made in Settings → Translations survive
                // re-seeding.
                $existing = Translation::withTrashed()
                    ->where('language_id', $language->id)
                    ->pluck('key')
                    ->flip();

                $added = 0;
                foreach ($keys as $key => $value) {
                    if (isset($existing[$key])) {
                        continue;
                    }
                    Translation::create([
                        'language_id' => $language->id,
                        'key' => $key,
                        'value' => $value,
                        'created_by' => 1,
                    ]);
                    $added++;
                }

                $this->command?->info("Translations [{$lang['code']}]: {$added} added, ".(count($keys) - $added).' already present.');
            }
        });
    }
}
