<?php

namespace App\Support;

/**
 * The API's own messages (`message`, `error`, `errors` of a JSON response)
 * in the request's language. Controllers write them in English; for Khmer:
 *   - a fixed message is looked up in lang/kh.json (exact English text),
 *   - a message with numbers / names in it matches a pattern below
 *     (:1, :2 … are the parts taken from the English message),
 *   - Laravel's validation messages are already Khmer (lang/kh/validation.php).
 * A message with no translation stays as it is.
 */
class ApiMessages
{
    // English pattern => Khmer text.
    private const PATTERNS = [
        'kh' => [
            '/^(\d+) invoice\(s\) issued$/'                                   => 'បានចេញវិក្កយបត្រ :1',
            '/^(\d+) draft\(s\) issued, (\d+) invoice\(s\) generated$/'       => 'បានចេញវិក្កយបត្រព្រាង :1 និងបង្កើតវិក្កយបត្រថ្មី :2',
            '/^(\d+) invoice\(s\) back to draft$/'                            => 'បានប្តូរវិក្កយបត្រ :1 ទៅព្រាងវិញ',
            '/^Invoice (.+) belongs to another customer\.$/'                  => 'វិក្កយបត្រ :1 ជារបស់អតិថិជនផ្សេង។',
            '/^Invoice (.+) is a draft: issue it first\.$/'                   => 'វិក្កយបត្រ :1 នៅជាព្រាង៖ សូមចេញវិក្កយបត្រជាមុនសិន។',
            '/^Invoice (.+) is cancelled\.$/'                                 => 'វិក្កយបត្រ :1 ត្រូវបានលុបចោល។',
            '/^Invoice (.+): only (.+) remains to pay\.$/'                    => 'វិក្កយបត្រ :1៖ នៅសល់ត្រូវបង់តែ :2 ប៉ុណ្ណោះ។',
            '/^The amount is more than the customer owes \((.+)\)\.$/'        => 'ចំនួនទឹកប្រាក់លើសពីអ្វីដែលអតិថិជនជំពាក់ (:1)។',
            '/^The same location_code is used twice in this form\.$/'         => 'លេខកូដទីតាំងដដែលត្រូវបានប្រើពីរដងក្នុងទម្រង់នេះ។',
            '/^The same meter_number is used twice in this form\.$/'          => 'លេខនាឡិកាដដែលត្រូវបានប្រើពីរដងក្នុងទម្រង់នេះ។',
            '/^You do not have permission: (.+)\.$/'                          => 'អ្នកមិនមានសិទ្ធិ៖ :1។',
            '/^Too many invoices to print at once \((\d+)\)\. Choose a branch or zones to print fewer than (\d+)\.$/'
                => 'វិក្កយបត្រច្រើនពេកសម្រាប់បោះពុម្ពម្តង (:1)។ សូមជ្រើសរើសសាខា ឬតំបន់ ដើម្បីបោះពុម្ពតិចជាង :2។',
            '/^Import completed\. (\d+) key\(s\) created, (\d+) skipped \(already exist\)\.$/'
                => 'បាននាំចូលរួចរាល់។ បានបង្កើត :1 រំលង :2 (មានរួចហើយ)។',
            '/^Import completed\. (\d+) translation\(s\) imported, (\d+) row\(s\) skipped\.$/'
                => 'បាននាំចូលរួចរាល់។ បាននាំចូលការបកប្រែ :1 រំលង :2 ជួរ។',
            '/^Failed to export: (.*)$/s'                                     => 'នាំចេញមិនបានសម្រេច៖ :1',
            '/^Failed to import: (.*)$/s'                                     => 'នាំចូលមិនបានសម្រេច៖ :1',
            '/^Import failed: (.*)$/s'                                        => 'នាំចូលមិនបានសម្រេច៖ :1',
        ],
    ];

    public static function translate(mixed $message, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        if (! is_string($message) || $message === '' || $locale === 'en') {
            return $message;
        }

        // Exact text (lang/{locale}.json).
        $exact = __($message, [], $locale);
        if ($exact !== $message) {
            return $exact;
        }

        foreach (self::PATTERNS[$locale] ?? [] as $pattern => $text) {
            if (preg_match($pattern, $message, $m)) {
                foreach (array_slice($m, 1) as $i => $part) {
                    $text = str_replace(':' . ($i + 1), $part, $text);
                }

                return $text;
            }
        }

        return $message;
    }

    // `message`, `error` and every `errors` message of a response body.
    public static function translateBody(array $body, ?string $locale = null): array
    {
        foreach (['message', 'error'] as $key) {
            if (isset($body[$key]) && is_string($body[$key])) {
                $body[$key] = self::translate($body[$key], $locale);
            }
        }
        if (isset($body['errors']) && is_array($body['errors'])) {
            array_walk_recursive($body['errors'], function (&$m) use ($locale) {
                $m = self::translate($m, $locale);
            });
        }

        return $body;
    }
}
