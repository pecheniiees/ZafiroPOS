<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function organization(Request $request): Organization
    {
        $user = $request->user();

        if (! $user instanceof User || ! ($user->organization instanceof Organization)) {
            abort(403, 'No organization is assigned to this account.');
        }

        return $user->organization;
    }

    protected function organizationId(Request $request): int
    {
        return $this->organization($request)->id;
    }

    protected function ensureSameOrganization(?int $organizationId, int $currentOrganizationId): void
    {
        if ($organizationId !== $currentOrganizationId) {
            abort(404);
        }
    }
}
