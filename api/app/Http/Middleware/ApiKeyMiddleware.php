<?php

namespace App\Http\Middleware;

use App\Models\Integration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET KEY FROM HEADER
        $providedKey = $request->header('X-API-KEY')
                    ?? $request->bearerToken();

        if (!$providedKey) {
            return response()->json(['message' => 'API key is required'], 401);
        }

        //:::::::::::::::::::::::::::::::::::::::::: LOOKUP IN DB
        $integration = Integration::where('api_key', $providedKey)->first();

        if (!$integration) {
            return response()->json(['message' => 'Invalid API key'], 401);
        }

        //:::::::::::::::::::::::::::::::::::::::::: CHECK ACTIVE
        if (!$integration->is_active) {
            return response()->json(['message' => 'API key is inactive'], 403);
        }

        //:::::::::::::::::::::::::::::::::::::::::: CHECK EXPIRY
        if ($integration->expires_at && $integration->expires_at->isPast()) {
            return response()->json(['message' => 'API key has expired'], 403);
        }

        //:::::::::::::::::::::::::::::::::::::::::: CHECK IP WHITELIST
        if (!empty($integration->allowed_ips)) {
            if (!in_array($request->ip(), $integration->allowed_ips)) {
                return response()->json(['message' => 'IP address not allowed'], 403);
            }
        }

        //:::::::::::::::::::::::::::::::::::::::::: STAMP LAST USED
        $integration->update(['last_used_at' => now()]);

        //:::::::::::::::::::::::::::::::::::::::::: BIND TO REQUEST
        $request->attributes->set('integration', $integration);

        return $next($request);
    }
}