<?php

namespace Tests\Feature;

use App\Models\CafeMenuCard;
use App\Models\Organization;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CafeMenuCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_menu_cards_page_uses_current_organization_warehouse_items(): void
    {
        $user = $this->cafeUser();
        $otherOrganization = Organization::factory()->create();
        $ownItem = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Куриное филе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 500,
            'sale_price' => 800,
        ]);
        WarehouseItem::query()->create([
            'organization_id' => $otherOrganization->id,
            'name' => 'Чужой товар',
            'barcode' => '2000000000015',
            'quantity' => 10,
            'purchase_price' => 100,
            'sale_price' => 150,
        ]);

        $this
            ->actingAs($user)
            ->get(route('cafe.menu-cards'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('business/cafe/menu-cards')
                ->where('warehouseItems.0.id', $ownItem->id)
                ->missing('warehouseItems.1')
                ->where('metrics.0.value', '0'));
    }

    public function test_menu_card_can_be_created_from_warehouse_items_with_costing(): void
    {
        $user = $this->cafeUser();
        $chicken = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Куриное филе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 500,
            'sale_price' => 800,
        ]);
        $pasta = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Паста',
            'barcode' => '2000000000015',
            'quantity' => 10,
            'purchase_price' => 200,
            'sale_price' => 350,
        ]);

        $this
            ->actingAs($user)
            ->post(route('cafe.menu-cards.store'), [
                'name' => 'Паста с курицей',
                'category' => 'Горячее',
                'portion' => '320 г',
                'sale_price' => 3200,
                'status' => CafeMenuCard::STATUS_ACTIVE,
                'ingredients' => [
                    [
                        'warehouse_item_id' => $chicken->id,
                        'quantity' => 0.4,
                    ],
                    [
                        'warehouse_item_id' => $pasta->id,
                        'quantity' => 0.5,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cafe.menu-cards'));

        $card = CafeMenuCard::query()->with('ingredients')->firstOrFail();

        $this->assertSame($user->organization_id, $card->organization_id);
        $this->assertSame('Паста с курицей', $card->name);
        $this->assertCount(2, $card->ingredients);
        $this->assertDatabaseHas('cafe_menu_card_ingredients', [
            'cafe_menu_card_id' => $card->id,
            'warehouse_item_id' => $chicken->id,
            'quantity' => '0.400',
        ]);

        $this
            ->actingAs($user)
            ->get(route('cafe.menu-cards'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('cards.0.name', 'Паста с курицей')
                ->where('cards.0.cost_price', 300)
                ->where('cards.0.margin', 2900)
                ->where('cards.0.ingredients.0.name', 'Куриное филе'));
    }

    private function cafeUser(): User
    {
        $organization = Organization::factory()->create([
            'type' => Organization::TYPE_CAFE,
        ]);

        return User::factory()->create([
            'organization_id' => $organization->id,
            'role' => User::ROLE_ADMINISTRATOR,
        ]);
    }
}
