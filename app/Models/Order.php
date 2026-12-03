<?php

namespace App\Models;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    public const SPECIFICATION_FIELDS = ['customer_id', 'title', 'description', 'size', 'requested_material', 'finishing', 'quantity'];

    protected $attributes = ['status' => OrderStatus::Pending->value];

    protected $fillable = [
        'title', 'description', 'size', 'requested_material', 'finishing', 'quantity', 'deadline', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'quantity' => 'integer',
            'deadline' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    protected function deadline(): Attribute
    {
        return Attribute::set(fn ($value) => $this->asDateTime($value)->toDateString());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]);
    }

    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        $statuses = match ($actor->assignedRole()) {
            Role::Designer => [OrderStatus::Pending, OrderStatus::InDesign, OrderStatus::WaitingApproval],
            Role::Inventory => [OrderStatus::WaitingMaterial, OrderStatus::ReadyProduction, OrderStatus::InProduction, OrderStatus::Completed],
            Role::Production => [OrderStatus::ReadyProduction, OrderStatus::InProduction, OrderStatus::Completed],
            default => [],
        };

        if (in_array($actor->assignedRole(), [Role::Owner, Role::Admin], true)) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($actor, $statuses): void {
            $scope->whereIn('status', $statuses);

            if ($actor->assignedRole() === Role::Designer) {
                $scope->orWhereHas('designRevisions');
            }

            if ($actor->assignedRole() === Role::Inventory) {
                $scope->orWhere(fn (Builder $cancelled) => $cancelled->where('status', OrderStatus::Cancelled)
                    ->whereHas('designRevisions', fn (Builder $history) => $history->where('approval_status', DesignApprovalStatus::Approved)));
            }
        });
    }

    public function canEditSpecifications(bool $lockHistory = false): bool
    {
        if (! in_array($this->status, [OrderStatus::Pending, OrderStatus::InDesign], true)) {
            return false;
        }

        return $this->designRevisions()->when($lockHistory, fn (Builder $history) => $history->lockForUpdate())
            ->first(['id']) === null;
    }

    public function designRevisions(): HasMany
    {
        return $this->hasMany(DesignRevision::class)->chaperone('order');
    }

    public function orderMaterials(): HasMany
    {
        return $this->hasMany(OrderMaterial::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function productionHistories(): HasMany
    {
        return $this->hasMany(ProductionHistory::class);
    }

    public function latestDesignRevision(): HasOne
    {
        return $this->hasOne(DesignRevision::class)->latestOfMany('version');
    }

    public function approvedDesign(): HasOne
    {
        return $this->latestDesignRevision()->where('design_revisions.approval_status', DesignApprovalStatus::Approved);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
