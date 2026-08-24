<?php

namespace App\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $type
 * @property string $plan
 * @property string $status
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'type', 'plan', 'status', 'trial_ends_at'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    public const PLAN_STARTER = 'starter';

    public const TYPE_RETAIL = 'retail';

    public const TYPE_CLOTHING_STORE = 'clothing_store';

    public const TYPE_CAFE = 'cafe';

    public const STATUS_TRIALING = 'trialing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_RETAIL,
            self::TYPE_CLOTHING_STORE,
            self::TYPE_CAFE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_RETAIL => 'Розничный магазин',
            self::TYPE_CLOTHING_STORE => 'Магазин одежды',
            self::TYPE_CAFE => 'Кафе / ресторан',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }

    /**
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_TRIALING,
            self::STATUS_ACTIVE,
            self::STATUS_SUSPENDED,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_TRIALING => 'Пробный период',
            self::STATUS_ACTIVE => 'Активна',
            self::STATUS_SUSPENDED => 'Выключена',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function isEnabled(): bool
    {
        return in_array($this->status, [self::STATUS_TRIALING, self::STATUS_ACTIVE], true);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<WarehouseItem, $this>
     */
    public function warehouseItems(): HasMany
    {
        return $this->hasMany(WarehouseItem::class);
    }

    /**
     * @return HasMany<CafeTable, $this>
     */
    public function cafeTables(): HasMany
    {
        return $this->hasMany(CafeTable::class);
    }

    /**
     * @return HasMany<WarehouseMovement, $this>
     */
    public function warehouseMovements(): HasMany
    {
        return $this->hasMany(WarehouseMovement::class);
    }

    /**
     * @return HasMany<PosShift, $this>
     */
    public function posShifts(): HasMany
    {
        return $this->hasMany(PosShift::class);
    }

    /**
     * @return HasMany<PosSale, $this>
     */
    public function posSales(): HasMany
    {
        return $this->hasMany(PosSale::class);
    }

    /**
     * @return HasMany<RolePageAccess, $this>
     */
    public function rolePageAccesses(): HasMany
    {
        return $this->hasMany(RolePageAccess::class);
    }

    public function whatsappSetting(): HasOne
    {
        return $this->hasOne(OrganizationWhatsappSetting::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
        ];
    }

    public static function makeSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'organization';
        $slug = $baseSlug;
        $counter = 2;

        while (self::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
