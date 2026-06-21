<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/organizations', [
            'organizations' => Organization::query()
                ->withCount('users')
                ->latest()
                ->get()
                ->map(fn (Organization $organization): array => $this->organizationPayload($organization)),
            'availableTypes' => $this->typeOptions(),
            'availableStatuses' => $this->statusOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(Organization::types())],
            'status' => ['required', 'string', Rule::in(Organization::statuses())],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', Password::defaults()],
        ]);

        DB::transaction(function () use ($validated): void {
            $organization = Organization::query()->create([
                'name' => $validated['name'],
                'slug' => Organization::makeSlug($validated['name']),
                'type' => $validated['type'],
                'plan' => Organization::PLAN_STARTER,
                'status' => $validated['status'],
                'trial_ends_at' => $validated['status'] === Organization::STATUS_TRIALING
                    ? now()->addDays(14)
                    : null,
            ]);

            $administrator = User::query()->create([
                'organization_id' => $organization->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'],
                'role' => User::ROLE_ADMINISTRATOR,
            ]);

            $administrator->forceFill([
                'email_verified_at' => now(),
            ])->save();
        });

        return to_route('admin.organizations.index');
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(Organization::types())],
            'status' => ['required', 'string', Rule::in(Organization::statuses())],
        ]);

        $organization->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'status' => $validated['status'],
            'trial_ends_at' => $validated['status'] === Organization::STATUS_TRIALING
                ? ($organization->trial_ends_at ?? now()->addDays(14))
                : null,
        ]);

        return to_route('admin.organizations.index');
    }

    public function enable(Organization $organization): RedirectResponse
    {
        $organization->update([
            'status' => Organization::STATUS_ACTIVE,
            'trial_ends_at' => null,
        ]);

        return to_route('admin.organizations.index');
    }

    public function disable(Organization $organization): RedirectResponse
    {
        $organization->update([
            'status' => Organization::STATUS_SUSPENDED,
            'trial_ends_at' => null,
        ]);

        return to_route('admin.organizations.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationPayload(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'type' => $organization->type,
            'type_label' => $organization->typeLabel(),
            'plan' => $organization->plan,
            'status' => $organization->status,
            'status_label' => $organization->statusLabel(),
            'trial_ends_at' => $organization->trial_ends_at?->format('d.m.Y'),
            'users_count' => (int) ($organization->getAttribute('users_count') ?? $organization->users()->count()),
            'created_at' => $organization->created_at?->format('d.m.Y'),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function typeOptions(): array
    {
        return collect(Organization::typeLabels())
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return collect(Organization::statusLabels())
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }
}
