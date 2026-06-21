<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function edit(Request $request): Response
    {
        $organization = $this->organization($request);

        return Inertia::render('settings/organization', [
            'organization' => $this->organizationPayload($organization),
            'availableTypes' => $this->availableTypeOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $this->organization($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(Organization::types())],
        ]);

        $organization->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
        ]);

        return to_route('organization.edit');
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
            'trial_ends_at' => $organization->trial_ends_at?->format('d.m.Y'),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function availableTypeOptions(): array
    {
        return collect(Organization::typeLabels())
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }
}
