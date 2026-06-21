<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Organization::makeSlug($name),
            'type' => Organization::TYPE_RETAIL,
            'plan' => Organization::PLAN_STARTER,
            'status' => Organization::STATUS_TRIALING,
            'trial_ends_at' => now()->addDays(14),
        ];
    }
}
