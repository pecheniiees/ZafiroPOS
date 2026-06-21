<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccessPages;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'organization' => /** @return array<string, mixed>|null */ function () use ($request): ?array {
                $user = $request->user();

                if (! $user instanceof User || ! $user->organization) {
                    return null;
                }

                return [
                    'id' => $user->organization->id,
                    'name' => $user->organization->name,
                    'slug' => $user->organization->slug,
                    'type' => $user->organization->type,
                    'type_label' => $user->organization->typeLabel(),
                    'plan' => $user->organization->plan,
                    'status' => $user->organization->status,
                    'trial_ends_at' => $user->organization->trial_ends_at?->toDateString(),
                ];
            },
            'access' => fn () => $request->user() instanceof User
                ? AccessPages::accessMap($request->user())
                : [],
            'flash' => [
                'sale' => fn () => $request->session()->get('sale'),
                'shiftClosed' => fn () => $request->session()->get('shiftClosed'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
