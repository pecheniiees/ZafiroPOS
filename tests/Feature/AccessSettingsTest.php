<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\RolePageAccess;
use App\Models\User;
use App\Support\AccessPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccessSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_from_access_settings_page(): void
    {
        $this
            ->get(route('access.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_view_access_settings_page(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this
            ->actingAs($user)
            ->get(route('access.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/access')
                ->has('roles', 3)
                ->has('pages', 6)
                ->where('permissions.cashier.dashboard', true)
            );
    }

    public function test_access_settings_include_pages_for_current_organization_type(): void
    {
        $organization = Organization::factory()->create([
            'type' => Organization::TYPE_CAFE,
        ]);
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this
            ->actingAs($user)
            ->get(route('access.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/access')
                ->has('pages', 9)
                ->where('permissions.cashier.cafe_menu_cards', true)
                ->missing('permissions.cashier.clothing_assortment')
            );
    }

    public function test_organization_type_limits_specialized_pages(): void
    {
        $organization = Organization::factory()->create([
            'type' => Organization::TYPE_CLOTHING_STORE,
        ]);
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this
            ->actingAs($user)
            ->get(route('clothing.assortment'))
            ->assertOk();

        $this
            ->actingAs($user)
            ->get(route('cafe.menu-cards'))
            ->assertForbidden();
    }

    public function test_access_settings_can_deny_page_for_role(): void
    {
        $administrator = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);
        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
        ]);

        $permissions = $this->fullPermissionMatrix();
        $permissions[User::ROLE_CASHIER][AccessPages::DASHBOARD] = false;

        $this
            ->actingAs($administrator)
            ->patch(route('access.update'), [
                'permissions' => $permissions,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('access.edit'));

        $this->assertDatabaseHas('role_page_accesses', [
            'role' => User::ROLE_CASHIER,
            'page' => AccessPages::DASHBOARD,
            'allowed' => false,
        ]);

        $this
            ->actingAs($cashier)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this
            ->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk();
    }

    public function test_access_settings_are_scoped_to_current_organization(): void
    {
        $administrator = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);
        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
        ]);
        $otherOrganization = Organization::factory()->create();
        $otherCashier = User::factory()->create([
            'organization_id' => $otherOrganization->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $permissions = $this->fullPermissionMatrix();
        $permissions[User::ROLE_CASHIER][AccessPages::DASHBOARD] = false;

        $this
            ->actingAs($administrator)
            ->patch(route('access.update'), [
                'permissions' => $permissions,
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($cashier)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this
            ->actingAs($otherCashier)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_administrator_keeps_access_even_if_payload_disables_it(): void
    {
        $administrator = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);
        $permissions = $this->fullPermissionMatrix(false);

        $this
            ->actingAs($administrator)
            ->patch(route('access.update'), [
                'permissions' => $permissions,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            RolePageAccess::query()
                ->where('role', User::ROLE_ADMINISTRATOR)
                ->where('page', AccessPages::DASHBOARD)
                ->firstOrFail()
                ->allowed,
        );

        $this
            ->actingAs($administrator)
            ->get(route('dashboard'))
            ->assertOk();
    }

    /**
     * @return array<string, array<string, bool>>
     */
    private function fullPermissionMatrix(bool $allowed = true): array
    {
        $permissions = [];

        foreach (User::roles() as $role) {
            foreach (AccessPages::keys() as $page) {
                $permissions[$role][$page] = $allowed;
            }
        }

        return $permissions;
    }
}
