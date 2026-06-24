<?php

namespace App\Services;

use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\WarehouseItem;
use App\Models\WarehouseMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosSaleService
{
    /**
     * @param  array<int, array{id: int|string, quantity: int|string}>  $items
     */
    public function createSale(
        int $organizationId,
        ?int $userId,
        string $paymentMethod,
        float $paidAmount,
        array $items,
        ?int $cafeTableId = null,
    ): PosSale {
        $requestedItems = $this->collectRequestedItems($items);

        if ($requestedItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Добавьте товары в чек.',
            ]);
        }

        return DB::transaction(function () use (
            $organizationId,
            $userId,
            $paymentMethod,
            $paidAmount,
            $requestedItems,
            $cafeTableId,
        ): PosSale {
            $shift = PosShift::query()
                ->where('organization_id', $organizationId)
                ->where('user_id', $userId)
                ->whereNull('closed_at')
                ->lockForUpdate()
                ->first();

            if (! $shift instanceof PosShift) {
                throw ValidationException::withMessages([
                    'shift' => 'Откройте смену перед продажей.',
                ]);
            }

            $items = WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->whereIn('id', array_keys($requestedItems))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;

            foreach ($requestedItems as $itemId => $quantity) {
                $item = $items->get($itemId);

                if (! $item instanceof WarehouseItem) {
                    throw ValidationException::withMessages([
                        'items' => 'Один из товаров не найден.',
                    ]);
                }

                if ($quantity > $item->quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Недостаточно остатка: {$item->name}.",
                    ]);
                }

                $subtotal += (float) $item->sale_price * $quantity;
            }

            $resolvedPaidAmount = $paymentMethod === PosSale::PAYMENT_CASH
                ? $paidAmount
                : $subtotal;

            if ($paymentMethod === PosSale::PAYMENT_CASH && $resolvedPaidAmount < $subtotal) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Внесенная сумма меньше суммы чека.',
                ]);
            }

            $sale = PosSale::query()->create([
                'organization_id' => $organizationId,
                'user_id' => $userId,
                'pos_shift_id' => $shift->id,
                'cafe_table_id' => $cafeTableId,
                'number' => PosSale::makeNumberForOrganization($organizationId),
                'payment_method' => $paymentMethod,
                'subtotal_amount' => $subtotal,
                'total_amount' => $subtotal,
                'paid_amount' => $resolvedPaidAmount,
                'change_amount' => max(0, $resolvedPaidAmount - $subtotal),
            ]);

            foreach ($requestedItems as $itemId => $quantity) {
                $item = $items->get($itemId);

                if (! $item instanceof WarehouseItem) {
                    continue;
                }

                $unitPrice = (float) $item->sale_price;

                $sale->items()->create([
                    'warehouse_item_id' => $item->id,
                    'item_name' => $item->name,
                    'barcode' => $item->barcode,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $unitPrice * $quantity,
                ]);

                $item->decrement('quantity', $quantity);
                $item->movements()->create([
                    'organization_id' => $organizationId,
                    'type' => WarehouseMovement::TYPE_WRITE_OFF,
                    'quantity' => $quantity,
                    'comment' => "Продажа {$sale->number}",
                ]);
            }

            return $sale->load('items');
        });
    }

    /**
     * @param  array<int, array{id: int|string, quantity: int|string}>  $items
     * @return array<int, int>
     */
    private function collectRequestedItems(array $items): array
    {
        $requestedItems = [];

        foreach ($items as $item) {
            $itemId = (int) $item['id'];
            $requestedItems[$itemId] = ($requestedItems[$itemId] ?? 0) + (int) $item['quantity'];
        }

        return $requestedItems;
    }
}
