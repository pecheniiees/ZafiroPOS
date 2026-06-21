<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $user_id
 * @property Carbon $opened_at
 * @property Carbon|null $closed_at
 * @property string $opening_cash_amount
 * @property string $cash_sales_amount
 * @property string $card_sales_amount
 * @property string $total_sales_amount
 * @property int $sales_count
 * @property string|null $expected_cash_amount
 * @property string|null $closing_cash_amount
 * @property string|null $difference_amount
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'user_id', 'opened_at', 'closed_at', 'opening_cash_amount', 'cash_sales_amount', 'card_sales_amount', 'total_sales_amount', 'sales_count', 'expected_cash_amount', 'closing_cash_amount', 'difference_amount', 'comment'])]
class PosShift extends Model
{
    protected static function booted(): void
    {
        static::creating(function (PosShift $shift): void {
            if ($shift->organization_id !== null || $shift->user_id === null) {
                return;
            }

            $organizationId = User::query()
                ->whereKey($shift->user_id)
                ->value('organization_id');

            if ($organizationId !== null) {
                $shift->organization_id = (int) $organizationId;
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
     * @return BelongsTo<User, $this>
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<PosSale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(PosSale::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash_amount' => 'decimal:2',
            'cash_sales_amount' => 'decimal:2',
            'card_sales_amount' => 'decimal:2',
            'total_sales_amount' => 'decimal:2',
            'sales_count' => 'integer',
            'expected_cash_amount' => 'decimal:2',
            'closing_cash_amount' => 'decimal:2',
            'difference_amount' => 'decimal:2',
        ];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }
}
