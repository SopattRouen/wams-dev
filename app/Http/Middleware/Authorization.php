<?php

namespace App\Http\Middleware;

use App\Models\Auth\Config as AuthConfig;
use Closure;
use App\Models\Integration;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class Authorization
{
    public function handle(Request $request, Closure $next, $permission)
    {
        $apiKey = $request->header('X-API-KEY');

        //:::::::::::::::::::::::::::::::::::::::::: API KEY PATH
        if ($apiKey) {
            $integration = Integration::where('api_key', $apiKey)->first();

            if (!$integration || !$integration->is_active) {
                return response()->json(['message' => 'Invalid or inactive API key'], 401);
            }

            if ($integration->expires_at && $integration->expires_at->isPast()) {
                return response()->json(['message' => 'API key has expired'], 403);
            }

            if (!empty($integration->allowed_ips) && !in_array($request->ip(), $integration->allowed_ips)) {
                return response()->json(['message' => 'IP address not allowed'], 403);
            }

            if ($permission && !$integration->hasPermission($permission)) {
                return response()->json(['message' => 'Forbidden: insufficient permissions'], 403);
            }

            $integration->update(['last_used_at' => now()]);
            $request->attributes->set('integration', $integration);

            return $next($request);
        }

        $user = JWTAuth::parseToken()->authenticate();

        if (!$user) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        // Skip permission check if user is root user
        $rootConfig = AuthConfig::where('key', 'root_user')->first();
        if ($rootConfig && isset($rootConfig->value['username'])) {
            if ($user->email === $rootConfig->value['username']) {
                return $next($request);
            }
        }

        if (!$user->hasPermission($permission)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
