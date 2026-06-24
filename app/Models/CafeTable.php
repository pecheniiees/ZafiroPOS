<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $zone
 * @property int $seats
 * @property string $status
 * @property string $shape
 * @property int $x_position
 * @property int $y_position
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'name', 'zone', 'seats', 'status', 'shape', 'x_position', 'y_position', 'sort_order'])]
class CafeTable extends Model
{
    public const STATUS_AVAILABLE = 'available';

    public const STATUS_OCCUPIED = 'occupied';

    public const STATUS_RESERVED = 'reserved';

    public const SHAPE_ROUND = 'round';

    public const SHAPE_OVAL = 'oval';

    /**
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_AVAILABLE,
            self::STATUS_OCCUPIED,
            self::STATUS_RESERVED,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_AVAILABLE => 'Свободен',
            self::STATUS_OCCUPIED => 'Занят',
            self::STATUS_RESERVED => 'Бронь',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    /**
     * @return array<int, string>
     */
    public static function shapes(): array
    {
        return [
            self::SHAPE_ROUND,
            self::SHAPE_OVAL,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function shapeLabels(): array
    {
        return [
            self::SHAPE_ROUND => 'Круглый',
            self::SHAPE_OVAL => 'Овальный',
        ];
    }

    public function shapeLabel(): string
    {
        return self::shapeLabels()[$this->shape] ?? $this->shape;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'x_position' => 'integer',
            'y_position' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
