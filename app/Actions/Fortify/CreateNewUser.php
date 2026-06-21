<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'organization_name' => ['required', 'string', 'max:255'],
            'organization_type' => ['nullable', 'string', Rule::in(Organization::types())],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $organization = Organization::query()->create([
                'name' => $input['organization_name'],
                'slug' => Organization::makeSlug($input['organization_name']),
                'type' => $input['organization_type'] ?? Organization::TYPE_RETAIL,
                'plan' => Organization::PLAN_STARTER,
                'status' => Organization::STATUS_TRIALING,
                'trial_ends_at' => now()->addDays(14),
            ]);

            return User::create([
                'organization_id' => $organization->id,
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'role' => User::ROLE_ADMINISTRATOR,
            ]);
        });
    }
}
