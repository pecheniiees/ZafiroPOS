<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Organization;
use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CafeFloorPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this
            ->get(route('cafe.floor-plan'))
            ->assertRedirect(route('login'));
    }

    public function test_floor_plan_lists_current_organization_tables(): void
    {
        $administrator = $this->cafeUser(User::ROLE_ADMINISTRATOR);
        $shift = PosShift::query()->create([
            'organization_id' => $administrator->organization_id,
            'user_id' => $administrator->id,
            'opened_at' => now(),
            'opening_cash_amount' => 0,
        ]);
        $product = WarehouseItem::query()->create([
            'organization_id' => $administrator->organization_id,
            'name' => 'Кофе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 80,
            'sale_price' => 120,
        ]);
        $otherOrganization = Organization::factory()->create([
            'type' => Organization::TYPE_CAFE,
        ]);
        $ownTable = $this->createTable([
            'organization_id' => $administrator->organization_id,
            'name' => 'A1',
            'seats' => 4,
        ]);
        $this->createTable([
            'organization_id' => $otherOrganization->id,
            'name' => 'B1',
        ]);

        $this
            ->actingAs($administrator)
            ->get(route('cafe.floor-plan'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('business/cafe/floor-plan')
                ->where('canManage', true)
                ->where('tables.0.id', $ownTable->id)
                ->where('tables.0.status_label', 'Свободен')
                ->where('metrics.0.value', '1')
                ->where('metrics.1.value', '4')
                ->where('currentShift.id', $shift->id)
                ->where('products.0.id', $product->id)
                ->missing('tables.1'));
    }

    public function test_cashier_can_view_floor_plan_without_management_controls(): void
    {
        $cashier = $this->cafeUser(User::ROLE_CASHIER);

        $this
            ->actingAs($cashier)
            ->get(route('cafe.floor-plan'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('business/cafe/floor-plan')
                ->where('canManage', false));
    }

    public function test_administrator_can_create_table(): void
    {
        $administrator = $this->cafeUser(User::ROLE_ADMINISTRATOR);

        $this
            ->actingAs($administrator)
            ->post(route('cafe.floor-plan.tables.store'), [
                'name' => 'A1',
                'zone' => 'Основной зал',
                'seats' => 4,
                'status' => CafeTable::STATUS_AVAILABLE,
                'shape' => CafeTable::SHAPE_ROUND,
                'x_position' => 30,
                'y_position' => 40,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cafe.floor-plan'));

        $this->assertDatabaseHas('cafe_tables', [
            'organization_id' => $administrator->organization_id,
            'name' => 'A1',
            'zone' => 'Основной зал',
            'seats' => 4,
            'status' => CafeTable::STATUS_AVAILABLE,
            'shape' => CafeTable::SHAPE_ROUND,
            'x_position' => 30,
            'y_position' => 40,
        ]);
    }

    public function test_cashier_cannot_create_table(): void
    {
        $cashier = $this->cafeUser(User::ROLE_CASHIER);

        $this
            ->actingAs($cashier)
            ->post(route('cafe.floor-plan.tables.store'), [
                'name' => 'A1',
                'zone' => 'Основной зал',
                'seats' => 4,
                'status' => CafeTable::STATUS_AVAILABLE,
                'shape' => CafeTable::SHAPE_ROUND,
                'x_position' => 30,
                'y_position' => 40,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('cafe_tables', [
            'organization_id' => $cashier->organization_id,
            'name' => 'A1',
        ]);
    }

    public function test_administrator_can_update_own_table_in_map_editing_mode(): void
    {
        $administrator = $this->cafeUser(User::ROLE_ADMINISTRATOR);
        $table = $this->createTable([
            'organization_id' => $administrator->organization_id,
            'name' => 'A1',
        ]);

        $this
            ->actingAs($administrator)
            ->patch(route('cafe.floor-plan.tables.update', $table), [
                'name' => 'A2',
                'zone' => 'VIP',
                'seats' => 6,
                'status' => CafeTable::STATUS_RESERVED,
                'shape' => CafeTable::SHAPE_OVAL,
                'x_position' => 65,
                'y_position' => 55,
                'map_editing' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cafe.floor-plan'));

        $this->assertDatabaseHas('cafe_tables', [
            'id' => $table->id,
            'name' => 'A2',
            'zone' => 'VIP',
            'seats' => 6,
            'status' => CafeTable::STATUS_RESERVED,
            'shape' => CafeTable::SHAPE_OVAL,
            'x_position' => 65,
            'y_position' => 55,
        ]);
    }

    public function test_administrator_status_update_keeps_layout_fields_without_map_editing_mode(): void
    {
        $administrator = $this->cafeUser(User::ROLE_ADMINISTRATOR);
        $table = $this->createTable([
            'organization_id' => $administrator->organization_id,
            'name' => 'A1',
            'zone' => 'Основной зал',
            'seats' => 4,
            'status' => CafeTable::STATUS_AVAILABLE,
            'shape' => CafeTable::SHAPE_ROUND,
            'x_position' => 30,
            'y_position' => 40,
        ]);

        $this
            ->actingAs($administrator)
            ->patch(route('cafe.floor-plan.tables.update', $table), [
                'name' => 'A2',
                'zone' => 'VIP',
                'seats' => 6,
                'status' => CafeTable::STATUS_RESERVED,
                'shape' => CafeTable::SHAPE_OVAL,
                'x_position' => 65,
                'y_position' => 55,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cafe.floor-plan'));

        $this->assertDatabaseHas('cafe_tables', [
            'id' => $table->id,
            'name' => 'A1',
            'zone' => 'Основной зал',
            'seats' => 4,
            'status' => CafeTable::STATUS_RESERVED,
            'shape' => CafeTable::SHAPE_ROUND,
            'x_position' => 30,
            'y_position' => 40,
        ]);
    }

    public function test_administrator_can_create_table_order(): void
    {
        $administrator = $this->cafeUser(User::ROLE_ADMINISTRATOR);
        $table = $this->createTable([
            'organization_id' => $administrator->organization_id,
            'name' => 'T2',
        ]);
        $shift = PosShift::query()->create([
            'organization_id' => $administrator->organization_id,
            'user_id' => $administrator->id,
            'opened_at' => now(),
            'opening_cash_amount' => 0,
        ]);
        $product = WarehouseItem::query()->create([
            'organization_id' => $administrator->organization_id,
            'name' => 'Кофе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 80,
            'sale_price' => 120,
        ]);

        $this
            ->actingAs($administrator)
            ->post(route('cafe.floor-plan.tables.orders.store', $table), [
                'payment_method' => PosSale::PAYMENT_CASH,
                'paid_amount' => 300,
                'items' => [
                    [
                        'id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cafe.floor-plan'))
            ->assertSessionHas('sale');

        $sale = PosSale::query()->with('items')->firstOrFail();

        $this->assertSame($table->id, $sale->cafe_table_id);
        $this->assertSame($shift->id, $sale->pos_shift_id);
        $this->assertSame('240.00', $sale->total_amount);
        $this->assertSame('300.00', $sale->paid_amount);
        $this->assertSame(8, $product->refresh()->quantity);
        $this->assertSame(2, $sale->items->first()?->quantity);
    }

    public function test_administrator_cannot_update_other_organization_table(): void
    {
        $administrator = $this->cafeUser(User::ROLE_ADMINISTRATOR);
        $otherOrganization = Organization::factory()->create([
            'type' => Organization::TYPE_CAFE,
        ]);
        $table = $this->createTable([
            'organization_id' => $otherOrganization->id,
            'name' => 'A1',
        ]);

        $this
            ->actingAs($administrator)
            ->patch(route('cafe.floor-plan.tables.update', $table), [
                'name' => 'A2',
                'zone' => 'VIP',
                'seats' => 6,
                'status' => CafeTable::STATUS_RESERVED,
                'shape' => CafeTable::SHAPE_OVAL,
                'x_position' => 65,
                'y_position' => 55,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('cafe_tables', [
            'id' => $table->id,
            'name' => 'A1',
        ]);
    }

    private function cafeUser(string $role): User
    {
        $organization = Organization::factory()->create([
            'type' => Organization::TYPE_CAFE,
        ]);

        return User::factory()->create([
            'organization_id' => $organization->id,
            'role' => $role,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTable(array $attributes = []): CafeTable
    {
        return CafeTable::query()->create([
            'organization_id' => $attributes['organization_id'],
            'name' => $attributes['name'] ?? 'T1',
            'zone' => $attributes['zone'] ?? 'Основной зал',
            'seats' => $attributes['seats'] ?? 4,
            'status' => $attributes['status'] ?? CafeTable::STATUS_AVAILABLE,
            'shape' => $attributes['shape'] ?? CafeTable::SHAPE_ROUND,
            'x_position' => $attributes['x_position'] ?? 50,
            'y_position' => $attributes['y_position'] ?? 50,
            'sort_order' => $attributes['sort_order'] ?? 1,
        ]);
    }
}
