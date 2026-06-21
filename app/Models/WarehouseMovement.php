<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $organization_id
 * @property int $warehouse_item_id
 * @property string $type
 * @property int $quantity
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'type', 'quantity', 'comment'])]
class WarehouseMovement extends Model
{
    public const TYPE_RECEIPT = 'receipt';

    public const TYPE_WRITE_OFF = 'write_off';

    protected static function booted(): void
    {
        static::creating(function (WarehouseMovement $movement): void {
            if ($movement->organization_id !== null) {
                return;
            }

            $organizationId = WarehouseItem::query()
                ->whereKey($movement->warehouse_item_id)
                ->value('organization_id');

            if ($organizationId !== null) {
                $movement->organization_id = (int) $organizationId;
            }
        });
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<WarehouseItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(WarehouseItem::class, 'warehouse_item_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }
}
