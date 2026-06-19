<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\RolePageAccess;
use App\Models\User;
use App\Support\AccessPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AccessController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/access', [
            'roles' => $this->roleOptions(),
            'pages' => AccessPages::pages(),
            'permissions' => $this->permissions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['required', 'array'],
        ]);

        /** @var array<string, mixed> $permissions */
        $permissions = $validated['permissions'];

        DB::transaction(function () use ($permissions): void {
            foreach (User::roles() as $role) {
                foreach (AccessPages::keys() as $page) {
                    $allowed = (bool) ($permissions[$role][$page] ?? false);

                    RolePageAccess::query()->updateOrCreate(
                        [
                            'role' => $role,
                            'page' => $page,
                        ],
                        [
                            'allowed' => $role === User::ROLE_ADMINISTRATOR ? true : $allowed,
                        ],
                    );
                }
            }
        });

        return to_route('access.edit');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function roleOptions(): array
    {
        return collect(User::roleLabels())
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<string, bool>>
     */
    private function permissions(): array
    {
        $storedPermissions = RolePageAccess::query()
            ->get(['role', 'page', 'allowed'])
            ->mapWithKeys(fn (RolePageAccess $access): array => [
                "{$access->role}:{$access->page}" => $access->allowed,
            ]);
        $permissions = [];

        foreach (User::roles() as $role) {
            foreach (AccessPages::keys() as $page) {
                $permissions[$role][$page] = $role === User::ROLE_ADMINISTRATOR
                    ? true
                    : (bool) ($storedPermissions["{$role}:{$page}"] ?? true);
            }
        }

        return $permissions;
    }
}
