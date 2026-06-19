<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $pos_shift_id
 * @property string $number
 * @property string $payment_method
 * @property string $subtotal_amount
 * @property string $total_amount
 * @property string $paid_amount
 * @property string $change_amount
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'pos_shift_id', 'number', 'payment_method', 'subtotal_amount', 'total_amount', 'paid_amount', 'change_amount'])]
class PosSale extends Model
{
    public const PAYMENT_CASH = 'cash';

    public const PAYMENT_CARD = 'card';

    /**
     * @return BelongsTo<User, $this>
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<PosShift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class, 'pos_shift_id');
    }

    /**
     * @return HasMany<PosSaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PosSaleItem::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    public static function makeNumber(): string
    {
        do {
            $number = 'S-'.now()->format('Ymd-His').'-'.random_int(100, 999);
        } while (self::query()->where('number', $number)->exists());

        return $number;
    }
}
