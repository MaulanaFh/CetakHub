<?php

namespace App\Models;

use App\Enums\StockCondition;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory, SoftDeletes;

    public const ZERO_STOCK = '0.000';

    private const CONDITION_SQL = 'CASE WHEN current_stock = 0 THEN ? WHEN current_stock <= minimum_stock THEN ? ELSE ? END';

    private const CONDITION_BINDINGS = [StockCondition::Empty->value, StockCondition::Low->value, StockCondition::Safe->value];

    protected $attributes = ['current_stock' => self::ZERO_STOCK];

    protected $fillable = ['name', 'unit', 'minimum_stock'];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'stock_condition' => StockCondition::class,
        ];
    }

    public function scopeWithStockCondition(Builder $query): Builder
    {
        return $query->addSelect('materials.*')
            ->selectRaw(self::CONDITION_SQL.' AS stock_condition', self::CONDITION_BINDINGS);
    }

    public function scopeStockCondition(Builder $query, StockCondition $condition): Builder
    {
        if ($condition === StockCondition::Low) {
            return $query->whereRaw('('.self::CONDITION_SQL.') IN (?, ?)', [
                ...self::CONDITION_BINDINGS, StockCondition::Low->value, StockCondition::Empty->value,
            ]);
        }

        return $query->whereRaw('('.self::CONDITION_SQL.') = ?', [...self::CONDITION_BINDINGS, $condition->value]);
    }

    public static function usesWholeUnits(string $unit): bool
    {
        return in_array(strtolower(trim($unit)), ['lembar', 'buah'], true);
    }

    public static function hasFraction(string $quantity): bool
    {
        return trim(explode('.', $quantity, 2)[1] ?? '', '0') !== '';
    }

    public function orderMaterials(): HasMany
    {
        return $this->hasMany(OrderMaterial::class);
    }

    public function activeOrderMaterials(): HasMany
    {
        return $this->orderMaterials()->whereHas('order', fn (Builder $orders) => $orders->active());
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
