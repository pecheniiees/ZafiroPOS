<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganization
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->organization_id === null) {
            abort(403, 'No organization is assigned to this account.');
        }

        if (! $user->organization?->isEnabled()) {
            abort(403, 'This organization is disabled.');
        }

        return $next($request);
    }
}
