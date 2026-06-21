<?php

namespace Tests\Feature;

use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('pos.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_pos_page(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('pos.index'));

        $response->assertOk();
    }

    public function test_cashier_can_sell_products(): void
    {
        $user = User::factory()->create();
        $shift = PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_cash_amount' => 100,
        ]);
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Кофе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 80,
            'sale_price' => 120.50,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('pos.sales.store'), [
                'payment_method' => 'cash',
                'paid_amount' => 300,
                'items' => [
                    [
                        'id' => $item->id,
                        'quantity' => 2,
                    ],
                ],
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('sale');

        $this->assertSame(8, $item->refresh()->quantity);

        $sale = PosSale::query()->with('items')->firstOrFail();

        $this->assertSame($user->id, $sale->user_id);
        $this->assertSame($shift->id, $sale->pos_shift_id);
        $this->assertSame('cash', $sale->payment_method);
        $this->assertSame('241.00', $sale->total_amount);
        $this->assertSame('300.00', $sale->paid_amount);
        $this->assertSame('59.00', $sale->change_amount);
        $this->assertCount(1, $sale->items);
        $this->assertSame(2, $sale->items->first()?->quantity);

        $this->assertDatabaseHas('warehouse_movements', [
            'warehouse_item_id' => $item->id,
            'type' => 'write_off',
            'quantity' => 2,
        ]);
    }

    public function test_card_sale_uses_total_as_paid_amount(): void
    {
        $user = User::factory()->create();
        PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_cash_amount' => 0,
        ]);
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Чай',
            'barcode' => '2000000000015',
            'quantity' => 4,
            'purchase_price' => 40,
            'sale_price' => 75,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('pos.sales.store'), [
                'payment_method' => 'card',
                'items' => [
                    [
                        'id' => $item->id,
                        'quantity' => 3,
                    ],
                ],
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pos.index'));

        $sale = PosSale::query()->firstOrFail();

        $this->assertSame('225.00', $sale->total_amount);
        $this->assertSame('225.00', $sale->paid_amount);
        $this->assertSame('0.00', $sale->change_amount);
        $this->assertSame(1, $item->refresh()->quantity);
    }

    public function test_sale_cannot_exceed_current_quantity(): void
    {
        $user = User::factory()->create();
        PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_cash_amount' => 0,
        ]);
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Товар',
            'barcode' => '2000000000008',
            'quantity' => 1,
            'purchase_price' => 50,
            'sale_price' => 80,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('pos.index'))
            ->post(route('pos.sales.store'), [
                'payment_method' => 'cash',
                'paid_amount' => 200,
                'items' => [
                    [
                        'id' => $item->id,
                        'quantity' => 2,
                    ],
                ],
            ]);

        $response
            ->assertSessionHasErrors('items')
            ->assertRedirect(route('pos.index'));

        $this->assertSame(1, $item->refresh()->quantity);
        $this->assertDatabaseCount('pos_sales', 0);
    }

    public function test_cashier_must_open_shift_before_sale(): void
    {
        $user = User::factory()->create();
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Товар',
            'barcode' => '2000000000008',
            'quantity' => 2,
            'purchase_price' => 50,
            'sale_price' => 80,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('pos.index'))
            ->post(route('pos.sales.store'), [
                'payment_method' => 'cash',
                'paid_amount' => 100,
                'items' => [
                    [
                        'id' => $item->id,
                        'quantity' => 1,
                    ],
                ],
            ]);

        $response
            ->assertSessionHasErrors('shift')
            ->assertRedirect(route('pos.index'));

        $this->assertSame(2, $item->refresh()->quantity);
        $this->assertDatabaseCount('pos_sales', 0);
    }

    public function test_cashier_can_open_and_close_shift(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post(route('pos.shifts.store'), [
                'opening_cash_amount' => 100,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pos.index'));

        $shift = PosShift::query()->firstOrFail();

        $this->assertSame($user->id, $shift->user_id);
        $this->assertNull($shift->closed_at);
        $this->assertSame('100.00', $shift->opening_cash_amount);

        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Кофе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 80,
            'sale_price' => 120,
        ]);

        $this
            ->actingAs($user)
            ->post(route('pos.sales.store'), [
                'payment_method' => 'cash',
                'paid_amount' => 150,
                'items' => [
                    [
                        'id' => $item->id,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $closeResponse = $this
            ->actingAs($user)
            ->patch(route('pos.shifts.close', $shift), [
                'closing_cash_amount' => 220,
                'comment' => 'Ок',
            ]);

        $closeResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('shiftClosed', fn (array $payload): bool => (int) $payload['id'] === $shift->id
                && (int) $payload['sales_count'] === 1
                && (float) $payload['total_sales_amount'] === 120.0
                && (float) $payload['closing_cash_amount'] === 220.0);

        $shift->refresh();

        $this->assertNotNull($shift->closed_at);
        $this->assertSame('120.00', $shift->cash_sales_amount);
        $this->assertSame('0.00', $shift->card_sales_amount);
        $this->assertSame('120.00', $shift->total_sales_amount);
        $this->assertSame(1, $shift->sales_count);
        $this->assertSame('220.00', $shift->expected_cash_amount);
        $this->assertSame('220.00', $shift->closing_cash_amount);
        $this->assertSame('0.00', $shift->difference_amount);
        $this->assertSame('Ок', $shift->comment);
    }

    public function test_cashier_cannot_open_second_shift(): void
    {
        $user = User::factory()->create();
        PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_cash_amount' => 0,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('pos.index'))
            ->post(route('pos.shifts.store'), [
                'opening_cash_amount' => 10,
            ]);

        $response
            ->assertSessionHasErrors('opening_cash_amount')
            ->assertRedirect(route('pos.index'));

        $this->assertDatabaseCount('pos_shifts', 1);
    }

    public function test_pos_recent_sales_include_only_current_open_shift(): void
    {
        $user = User::factory()->create();
        $closedShift = PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subDay()->addHour(),
            'opening_cash_amount' => 0,
            'total_sales_amount' => 80,
            'sales_count' => 1,
        ]);
        $currentShift = PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_cash_amount' => 0,
        ]);
        $oldSale = PosSale::query()->create([
            'user_id' => $user->id,
            'pos_shift_id' => $closedShift->id,
            'number' => 'S-old',
            'payment_method' => 'cash',
            'subtotal_amount' => 80,
            'total_amount' => 80,
            'paid_amount' => 100,
            'change_amount' => 20,
        ]);
        $currentSale = PosSale::query()->create([
            'user_id' => $user->id,
            'pos_shift_id' => $currentShift->id,
            'number' => 'S-current',
            'payment_method' => 'card',
            'subtotal_amount' => 120,
            'total_amount' => 120,
            'paid_amount' => 120,
            'change_amount' => 0,
        ]);

        $this
            ->actingAs($user)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('pos/index')
                ->where('recentSales.0.id', $currentSale->id)
                ->missing('recentSales.1'),
            );

        $this->assertNotSame($oldSale->id, $currentSale->id);
    }
}
