<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cafe_menu_card_id
 * @property int $warehouse_item_id
 * @property string $quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['warehouse_item_id', 'quantity'])]
class CafeMenuCardIngredient extends Model
{
    /**
     * @return BelongsTo<CafeMenuCard, $this>
     */
    public function menuCard(): BelongsTo
    {
        return $this->belongsTo(CafeMenuCard::class, 'cafe_menu_card_id');
    }

    /**
     * @return BelongsTo<WarehouseItem, $this>
     */
    public function warehouseItem(): BelongsTo
    {
        return $this->belongsTo(WarehouseItem::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
        ];
    }
}
