<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOrganizationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_platform_admin_can_view_organizations_page(): void
    {
        $platformAdmin = User::factory()->platformAdministrator()->create();
        Organization::factory()->create([
            'name' => 'Cafe Demo',
            'type' => Organization::TYPE_CAFE,
        ]);

        $this
            ->actingAs($platformAdmin)
            ->get(route('admin.organizations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/organizations')
                ->has('organizations', 1)
                ->where('organizations.0.name', 'Cafe Demo')
                ->where('organizations.0.type_label', 'Кафе / ресторан')
                ->has('availableTypes', 3)
                ->has('availableStatuses', 3)
            );
    }

    public function test_regular_organization_admin_cannot_manage_organizations(): void
    {
        $administrator = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this
            ->actingAs($administrator)
            ->get(route('admin.organizations.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_create_organization_with_administrator(): void
    {
        $platformAdmin = User::factory()->platformAdministrator()->create();

        $this
            ->actingAs($platformAdmin)
            ->post(route('admin.organizations.store'), [
                'name' => 'New Cafe',
                'type' => Organization::TYPE_CAFE,
                'status' => Organization::STATUS_ACTIVE,
                'admin_name' => 'Cafe Owner',
                'admin_email' => 'owner@example.com',
                'admin_password' => 'password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.organizations.index'));

        $organization = Organization::query()->where('name', 'New Cafe')->firstOrFail();
        $owner = User::query()->where('email', 'owner@example.com')->firstOrFail();

        $this->assertSame(Organization::TYPE_CAFE, $organization->type);
        $this->assertSame(Organization::STATUS_ACTIVE, $organization->status);
        $this->assertSame($organization->id, $owner->organization_id);
        $this->assertSame(User::ROLE_ADMINISTRATOR, $owner->role);
        $this->assertNotNull($owner->email_verified_at);
    }

    public function test_platform_admin_can_disable_and_enable_organization(): void
    {
        $platformAdmin = User::factory()->platformAdministrator()->create();
        $organization = Organization::factory()->create([
            'status' => Organization::STATUS_ACTIVE,
        ]);

        $this
            ->actingAs($platformAdmin)
            ->patch(route('admin.organizations.disable', $organization))
            ->assertRedirect(route('admin.organizations.index'));

        $this->assertSame(
            Organization::STATUS_SUSPENDED,
            $organization->fresh()?->status,
        );

        $this
            ->actingAs($platformAdmin)
            ->patch(route('admin.organizations.enable', $organization))
            ->assertRedirect(route('admin.organizations.index'));

        $this->assertSame(
            Organization::STATUS_ACTIVE,
            $organization->fresh()?->status,
        );
    }

    public function test_disabled_organization_users_are_blocked_from_tenant_pages(): void
    {
        $organization = Organization::factory()->create([
            'status' => Organization::STATUS_SUSPENDED,
        ]);
        $administrator = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this
            ->actingAs($administrator)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this
            ->actingAs($administrator)
            ->get(route('pos.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_dashboard_redirects_to_organizations(): void
    {
        $platformAdmin = User::factory()->platformAdministrator()->create();

        $this
            ->actingAs($platformAdmin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.organizations.index'));
    }
}
