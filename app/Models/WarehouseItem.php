<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $barcode
 * @property string|null $image_path
 * @property int $quantity
 * @property string $purchase_price
 * @property string $sale_price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'barcode', 'image_path', 'quantity', 'purchase_price', 'sale_price'])]
class WarehouseItem extends Model
{
    /**
     * @return HasMany<WarehouseMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(WarehouseMovement::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'purchase_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
        ];
    }

    public static function makeBarcode(): string
    {
        do {
            $base = '20'.str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
            $barcode = $base.self::ean13Checksum($base);
        } while (self::query()->where('barcode', $barcode)->exists());

        return $barcode;
    }

    private static function ean13Checksum(string $base): string
    {
        $sum = 0;

        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (string) ((10 - ($sum % 10)) % 10);
    }
}
