<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\WarehouseItem;
use Database\Seeders\FishingStoreProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FishingStoreProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fishing_store_product_seeder_creates_initial_assortment(): void
    {
        Organization::factory()->create();

        $this->seed(FishingStoreProductSeeder::class);

        $this->assertDatabaseCount('warehouse_items', 40);
        $this->assertDatabaseCount('warehouse_movements', 40);
        $this->assertDatabaseHas('warehouse_items', [
            'name' => 'Спиннинг универсальный 2.4 м 10-30 г',
            'quantity' => 7,
            'purchase_price' => '9800.00',
            'sale_price' => '13900.00',
        ]);
    }

    public function test_fishing_store_product_seeder_does_not_duplicate_or_reset_stock(): void
    {
        Organization::factory()->create();

        $this->seed(FishingStoreProductSeeder::class);

        $item = WarehouseItem::query()
            ->where('name', 'Спиннинг универсальный 2.4 м 10-30 г')
            ->firstOrFail();
        $item->update([
            'quantity' => 3,
        ]);

        $this->seed(FishingStoreProductSeeder::class);

        $this->assertDatabaseCount('warehouse_items', 40);
        $this->assertDatabaseCount('warehouse_movements', 40);
        $this->assertSame(3, $item->refresh()->quantity);
    }
}
