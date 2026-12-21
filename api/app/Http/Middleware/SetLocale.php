<?php

namespace App\Http\Middleware;

use App\Support\ApiMessages;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The request's language: X-Locale (the web app's picked language: kh / en),
 * else Accept-Language, else the app default. Validation messages then come
 * in that language (lang/kh/validation.php), and the API's own messages in a
 * JSON response are translated on the way out (App\Support\ApiMessages).
 */
class SetLocale
{
    public const SUPPORTED = ['kh', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $this->pick($request);
        app()->setLocale($locale);

        $response = $next($request);

        if ($locale !== 'en' && $response instanceof JsonResponse) {
            $body = $response->getData(true);
            if (is_array($body) && (isset($body['message']) || isset($body['error']) || isset($body['errors']))) {
                $response->setData(ApiMessages::translateBody($body, $locale));
            }
        }

        return $response;
    }

    private function pick(Request $request): string
    {
        $wanted = strtolower((string) $request->header('X-Locale'));
        if (in_array($wanted, self::SUPPORTED, true)) {
            return $wanted;
        }
        // Accept-Language: "km-KH,km;q=0.9" (km is Khmer's ISO code) or "en-US…".
        $preferred = strtolower(substr((string) $request->getPreferredLanguage(['km', 'kh', 'en']), 0, 2));

        return match ($preferred) {
            'km', 'kh' => 'kh',
            'en'       => 'en',
            default    => config('app.locale', 'en'),
        };
    }
}
