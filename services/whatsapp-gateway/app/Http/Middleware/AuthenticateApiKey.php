<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        if (! is_string($plain) || ! str_starts_with($plain, 'atlas_')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $key = ApiKey::query()->with('client')
            ->where('key_hash', hash('sha256', $plain))
            ->where('status', 'active')
            ->whereHas('client', fn ($query) => $query->where('status', 'active'))
            ->first();

        if (! $key) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $key->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('apiKey', $key);
        $request->attributes->set('client', $key->client);

        return $next($request);
    }
}
