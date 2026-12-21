<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class LogApiActivity
{
    protected array $hiddenKeys = [
        'password',
        'access_token',
        'refresh_token',
        'token',
        'authorization',
        'auth_user',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->method() !== 'GET') {
            $user = JWTAuth::user();

            ActivityLog::create([
                'user_id' => $user->id ?? null,
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'request_data' => $this->sanitize($request->all()),
                'response_data' => $this->sanitizeResponse($response->getContent()),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'response_status' => $response->getStatusCode() ?? null,
            ]);
        }

        return $response;
    }

    protected function sanitize($data)
    {
        // Uploaded files can't be JSON-encoded into the activity log — keep
        // just a lightweight descriptor instead of the object itself.
        if ($data instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            // The request may have moved the temp file away already (stored,
            // or kept as a chunk), so its size can't always be read.
            return [
                'file' => $data->getClientOriginalName(),
                'size' => is_file($data->getPathname()) ? $data->getSize() : null,
                'mime' => $data->getClientMimeType(),
            ];
        }

        if (is_object($data)) {
            return method_exists($data, 'toArray') ? $this->sanitize($data->toArray()) : (string) json_encode($data);
        }

        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $this->sanitize($decoded);
            }

            return $data;
        }

        if (is_array($data)) {
            $clean = [];
            foreach ($data as $key => $value) {
                if (in_array($key, $this->hiddenKeys, true)) {
                    continue;
                }
                $clean[$key] = $this->sanitize($value);
            }

            return $clean;
        }

        return $data;
    }

    protected function sanitizeResponse($content)
    {
        $decoded = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return json_encode($this->sanitize($decoded));
        }

        return $content;
    }
}
