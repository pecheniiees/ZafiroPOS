<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $platformAdmin = (array) config('app.platform_admin');

        User::factory()->platformAdministrator()->create([
            'name' => $platformAdmin['name'] ?? 'Главный администратор',
            'email' => $platformAdmin['email'] ?? 'admin@zafiro.local',
            'password' => $platformAdmin['password'] ?? 'password',
        ]);

        $organization = Organization::query()->create([
            'name' => 'Demo Store',
            'slug' => Organization::makeSlug('Demo Store'),
            'type' => Organization::TYPE_RETAIL,
            'plan' => Organization::PLAN_STARTER,
            'status' => Organization::STATUS_ACTIVE,
        ]);

        User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this->callWith(FishingStoreProductSeeder::class, [
            'organizationId' => $organization->id,
        ]);
    }
}
