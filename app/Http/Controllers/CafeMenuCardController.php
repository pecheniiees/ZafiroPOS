<?php

namespace App\Http\Controllers;

use App\Models\CafeMenuCard;
use App\Models\CafeMenuCardIngredient;
use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CafeMenuCardController extends Controller
{
    public function index(Request $request): Response
    {
        $organizationId = $this->organizationId($request);
        $cards = CafeMenuCard::query()
            ->with('ingredients.warehouseItem')
            ->where('organization_id', $organizationId)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return Inertia::render('business/cafe/menu-cards', [
            'cards' => $cards->map(fn (CafeMenuCard $card): array => $this->cardPayload($card)),
            'warehouseItems' => WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get()
                ->map(fn (WarehouseItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'barcode' => $item->barcode,
                    'image_url' => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
                    'quantity' => $item->quantity,
                    'purchase_price' => (float) $item->purchase_price,
                    'sale_price' => (float) $item->sale_price,
                ]),
            'statusOptions' => collect(CafeMenuCard::statusLabels())
                ->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                ])
                ->values()
                ->all(),
            'metrics' => [
                [
                    'label' => 'Карточек',
                    'value' => (string) $cards->count(),
                    'detail' => "{$cards->where('status', CafeMenuCard::STATUS_ACTIVE)->count()} активны в меню",
                ],
                [
                    'label' => 'Категорий',
                    'value' => (string) $cards->pluck('category')->unique()->count(),
                    'detail' => 'По созданным карточкам',
                ],
                [
                    'label' => 'Средняя цена',
                    'value' => (string) round($cards->avg(fn (CafeMenuCard $card): float => (float) $card->sale_price) ?? 0),
                    'detail' => 'По всем карточкам',
                ],
                [
                    'label' => 'Черновиков',
                    'value' => (string) $cards->where('status', CafeMenuCard::STATUS_DRAFT)->count(),
                    'detail' => 'Ожидают проверки',
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('cafe_menu_cards', 'name')
                    ->where('organization_id', $organizationId),
            ],
            'category' => ['required', 'string', 'max:120'],
            'portion' => ['required', 'string', 'max:80'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'status' => ['required', Rule::in(CafeMenuCard::statuses())],
            'ingredients' => ['required', 'array', 'min:1', 'max:100'],
            'ingredients.*.warehouse_item_id' => [
                'required',
                'integer',
                Rule::exists('warehouse_items', 'id')
                    ->where('organization_id', $organizationId),
            ],
            'ingredients.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:1000000'],
        ]);

        $ingredients = $this->normalizeIngredients($validated['ingredients']);

        if ($ingredients === []) {
            throw ValidationException::withMessages([
                'ingredients' => 'Добавьте ингредиенты из склада.',
            ]);
        }

        DB::transaction(function () use ($validated, $ingredients, $organizationId): void {
            $card = CafeMenuCard::query()->create([
                'organization_id' => $organizationId,
                'name' => $validated['name'],
                'category' => $validated['category'],
                'portion' => $validated['portion'],
                'sale_price' => $validated['sale_price'],
                'status' => $validated['status'],
            ]);

            foreach ($ingredients as $warehouseItemId => $quantity) {
                $card->ingredients()->create([
                    'warehouse_item_id' => $warehouseItemId,
                    'quantity' => $quantity,
                ]);
            }
        });

        return to_route('cafe.menu-cards');
    }

    /**
     * @return array<string, mixed>
     */
    private function cardPayload(CafeMenuCard $card): array
    {
        $ingredients = $card->ingredients
            ->filter(fn (CafeMenuCardIngredient $ingredient): bool => $ingredient->warehouseItem instanceof WarehouseItem)
            ->map(function (CafeMenuCardIngredient $ingredient): array {
                /** @var WarehouseItem $item */
                $item = $ingredient->warehouseItem;
                $quantity = (float) $ingredient->quantity;
                $unitCost = (float) $item->purchase_price;

                return [
                    'id' => $ingredient->id,
                    'warehouse_item_id' => $item->id,
                    'name' => $item->name,
                    'barcode' => $item->barcode,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $unitCost * $quantity,
                ];
            })
            ->values();

        $cost = $ingredients->sum(fn (array $ingredient): float => $ingredient['total_cost']);
        $salePrice = (float) $card->sale_price;

        return [
            'id' => $card->id,
            'name' => $card->name,
            'category' => $card->category,
            'portion' => $card->portion,
            'status' => $card->status,
            'status_label' => $card->statusLabel(),
            'sale_price' => $salePrice,
            'cost_price' => $cost,
            'margin' => $salePrice - $cost,
            'food_cost_percent' => $salePrice > 0 ? ($cost / $salePrice) * 100 : 0,
            'ingredients' => $ingredients,
        ];
    }

    /**
     * @param  array<int, array{warehouse_item_id: int|string, quantity: int|float|string}>  $ingredients
     * @return array<int, float>
     */
    private function normalizeIngredients(array $ingredients): array
    {
        $normalized = [];

        foreach ($ingredients as $ingredient) {
            $warehouseItemId = (int) $ingredient['warehouse_item_id'];
            $quantity = (float) $ingredient['quantity'];

            if ($quantity <= 0) {
                continue;
            }

            $normalized[$warehouseItemId] = ($normalized[$warehouseItemId] ?? 0) + $quantity;
        }

        return $normalized;
    }
}
