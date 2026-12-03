<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockMovement extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'decimal:3',
            'stock_before' => 'decimal:3',
            'stock_after' => 'decimal:3',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        return match ($actor->canSignIn() ? $actor->assignedRole() : null) {
            Role::Owner, Role::Admin, Role::Inventory => $query,
            Role::Production => $query->whereHas('order', fn (Builder $orders) => $orders->visibleTo($actor)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    public function canBeReversed(): bool
    {
        return $this->order_id === null && $this->reverses_id === null;
    }
}
