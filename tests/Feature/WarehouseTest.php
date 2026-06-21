<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('warehouse.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_warehouse(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('warehouse.index'));

        $response->assertOk();
    }

    public function test_warehouse_lists_only_current_organization_items(): void
    {
        $user = User::factory()->create();
        $otherOrganization = Organization::factory()->create();

        $ownItem = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Tenant item',
            'barcode' => '2000000000008',
            'quantity' => 5,
            'purchase_price' => 50,
            'sale_price' => 80,
        ]);
        WarehouseItem::query()->create([
            'organization_id' => $otherOrganization->id,
            'name' => 'Other tenant item',
            'barcode' => '2000000000015',
            'quantity' => 5,
            'purchase_price' => 50,
            'sale_price' => 80,
        ]);

        $this
            ->actingAs($user)
            ->get(route('warehouse.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('items.0.id', $ownItem->id)
                ->missing('items.1'));
    }

    public function test_item_can_be_created_with_generated_barcode(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post(route('warehouse.store'), [
                'name' => 'Тестовый товар',
                'quantity' => 12,
                'barcode' => null,
                'image' => UploadedFile::fake()->image('item.jpg'),
                'purchase_price' => 100,
                'sale_price' => 150,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warehouse.index'));

        $item = WarehouseItem::query()->firstOrFail();

        $this->assertSame('Тестовый товар', $item->name);
        $this->assertSame(12, $item->quantity);
        $this->assertMatchesRegularExpression('/^\d{13}$/', $item->barcode);
        $this->assertNotNull($item->image_path);
        Storage::disk('public')->assertExists($item->image_path);
        $this->assertDatabaseHas('warehouse_movements', [
            'warehouse_item_id' => $item->id,
            'type' => 'receipt',
            'quantity' => 12,
        ]);
    }

    public function test_item_image_can_be_replaced_and_removed(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $oldImage = UploadedFile::fake()
            ->image('old.jpg')
            ->store('warehouse-items', 'public');
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Товар',
            'barcode' => '2000000000008',
            'image_path' => $oldImage,
            'quantity' => 5,
            'purchase_price' => 50,
            'sale_price' => 80,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('warehouse.update', $item), [
                '_method' => 'patch',
                'name' => 'Товар с фото',
                'barcode' => $item->barcode,
                'image' => UploadedFile::fake()->image('new.jpg'),
                'purchase_price' => 60,
                'sale_price' => 90,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warehouse.index'));

        $item->refresh();

        $this->assertNotSame($oldImage, $item->image_path);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($item->image_path);

        $newImage = $item->image_path;

        $response = $this
            ->actingAs($user)
            ->post(route('warehouse.update', $item), [
                '_method' => 'patch',
                'name' => $item->name,
                'barcode' => $item->barcode,
                'remove_image' => true,
                'purchase_price' => 60,
                'sale_price' => 90,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warehouse.index'));

        $this->assertNull($item->refresh()->image_path);
        Storage::disk('public')->assertMissing($newImage);
    }

    public function test_receipt_and_write_off_change_quantity(): void
    {
        $user = User::factory()->create();
        $item = WarehouseItem::query()->create([
            'organization_id' => $user->organization_id,
            'name' => 'Товар',
            'barcode' => '2000000000008',
            'quantity' => 5,
            'purchase_price' => 50,
            'sale_price' => 80,
        ]);

        $this
            ->actingAs($user)
            ->post(route('warehouse.receipt', $item), [
                'quantity' => 4,
                'comment' => 'Поставка',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warehouse.index'));

        $this->assertSame(9, $item->refresh()->quantity);

        $this
            ->actingAs($user)
            ->post(route('warehouse.write-off', $item), [
                'quantity' => 3,
                'comment' => 'Брак',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warehouse.index'));

        $this->assertSame(6, $item->refresh()->quantity);
    }

    public function test_write_off_cannot_exceed_current_quantity(): void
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
            ->from(route('warehouse.index'))
            ->post(route('warehouse.write-off', $item), [
                'quantity' => 3,
                'comment' => null,
            ]);

        $response
            ->assertSessionHasErrors('quantity')
            ->assertRedirect(route('warehouse.index'));

        $this->assertSame(2, $item->refresh()->quantity);
    }
}
