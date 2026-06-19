<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccessPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $page): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! AccessPages::canAccess($user, $page)) {
            abort(403);
        }

        return $next($request);
    }
}
