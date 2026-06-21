<?php

namespace Tests\Feature;

use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('reports.sales'));

        $response->assertRedirect(route('login'));
    }

    public function test_report_excludes_current_open_shift_sales(): void
    {
        $user = User::factory()->create();
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Кофе',
            'barcode' => '2000000000008',
            'quantity' => 10,
            'purchase_price' => 80,
            'sale_price' => 120,
        ]);
        $closedShift = PosShift::query()->create([
            'user_id' => $user->id,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subDay()->addHour(),
            'opening_cash_amount' => 0,
            'cash_sales_amount' => 120,
            'total_sales_amount' => 120,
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
            'subtotal_amount' => 120,
            'total_amount' => 120,
            'paid_amount' => 150,
            'change_amount' => 30,
        ]);
        $oldSale->items()->create([
            'warehouse_item_id' => $item->id,
            'item_name' => $item->name,
            'barcode' => $item->barcode,
            'quantity' => 1,
            'unit_price' => 120,
            'total_price' => 120,
        ]);
        $currentSale = PosSale::query()->create([
            'user_id' => $user->id,
            'pos_shift_id' => $currentShift->id,
            'number' => 'S-current',
            'payment_method' => 'card',
            'subtotal_amount' => 240,
            'total_amount' => 240,
            'paid_amount' => 240,
            'change_amount' => 0,
        ]);
        $currentSale->items()->create([
            'warehouse_item_id' => $item->id,
            'item_name' => $item->name,
            'barcode' => $item->barcode,
            'quantity' => 2,
            'unit_price' => 120,
            'total_price' => 240,
        ]);

        $this
            ->actingAs($user)
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/sales')
                ->where('summary.sales_count', 1)
                ->where('summary.items_quantity', 1)
                ->where('summary.cash_amount', 120)
                ->where('summary.card_amount', 0)
                ->where('summary.total_amount', 120)
                ->where('sales.0.id', $oldSale->id)
                ->missing('sales.1'),
            );
    }
}
