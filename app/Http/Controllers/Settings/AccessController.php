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
    public function edit(Request $request): Response
    {
        $organization = $this->organization($request);

        return Inertia::render('settings/access', [
            'roles' => $this->roleOptions(),
            'pages' => AccessPages::pages($organization->type),
            'permissions' => $this->permissions($organization->id, $organization->type),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $this->organization($request);

        $validated = $request->validate([
            'permissions' => ['required', 'array'],
        ]);

        /** @var array<string, mixed> $permissions */
        $permissions = $validated['permissions'];

        DB::transaction(function () use ($permissions, $organization): void {
            foreach (User::roles() as $role) {
                foreach (AccessPages::keys($organization->type) as $page) {
                    $allowed = (bool) ($permissions[$role][$page] ?? false);

                    RolePageAccess::query()->updateOrCreate(
                        [
                            'organization_id' => $organization->id,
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
    private function permissions(int $organizationId, string $organizationType): array
    {
        $storedPermissions = RolePageAccess::query()
            ->where('organization_id', $organizationId)
            ->get(['role', 'page', 'allowed'])
            ->mapWithKeys(fn (RolePageAccess $access): array => [
                "{$access->role}:{$access->page}" => $access->allowed,
            ]);
        $permissions = [];

        foreach (User::roles() as $role) {
            foreach (AccessPages::keys($organizationType) as $page) {
                $permissions[$role][$page] = $role === User::ROLE_ADMINISTRATOR
                    ? true
                    : (bool) ($storedPermissions["{$role}:{$page}"] ?? true);
            }
        }

        return $permissions;
    }
}
