<?php

namespace App\Models;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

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

    public function scopeIncludingTerminalArchives(Builder $query): Builder
    {
        return $query->withTrashed()->where(fn (Builder $orders) => $orders->whereNull('orders.deleted_at')
            ->orWhereIn('orders.status', [OrderStatus::Completed, OrderStatus::Cancelled]));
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

    public function scopeWithConfirmedMaterialIssue(Builder $query): Builder
    {
        return $query->whereHas('orderMaterials')
            ->whereDoesntHave('orderMaterials', fn (Builder $requirements) => $requirements
                ->whereNotExists(fn (QueryBuilder $issue) => $issue->selectRaw('1')->from('stock_movements')
                    ->whereColumn('stock_movements.order_id', 'order_materials.order_id')
                    ->whereColumn('stock_movements.material_id', 'order_materials.material_id')
                    ->whereColumn('stock_movements.quantity', 'order_materials.quantity')
                    ->where('stock_movements.type', StockMovementType::Out)
                    ->whereNull('stock_movements.reverses_id')))
            ->whereDoesntHave('stockMovements', fn (Builder $movements) => $movements
                ->whereNotExists(fn (QueryBuilder $requirement) => $requirement->selectRaw('1')->from('order_materials')
                    ->whereColumn('order_materials.order_id', 'stock_movements.order_id')
                    ->whereColumn('order_materials.material_id', 'stock_movements.material_id')));
    }

    public function scopeAtProductionStage(Builder $query, ProductionStatus $stage): Builder
    {
        $history = $stage->history();

        // The exact count and ascending IDs ensure the complete sequence ends at this stage.
        return $query->where('orders.status', $stage->orderStatus())
            ->has('productionHistories', '=', count($history))
            ->whereExists(function (QueryBuilder $sequence) use ($history): void {
                $sequence->selectRaw('1')->from('production_histories as stage_0')
                    ->whereColumn('stage_0.order_id', 'orders.id')
                    ->where('stage_0.status', $history[0]);

                foreach (array_slice($history, 1, null, true) as $index => $status) {
                    $current = 'stage_'.$index;
                    $previous = 'stage_'.($index - 1);
                    $sequence->join('production_histories as '.$current, $current.'.order_id', '=', 'stage_0.order_id')
                        ->whereColumn($current.'.id', '>', $previous.'.id')
                        ->where($current.'.status', $status);
                }
            });
    }

    public function scopeInProductionWorkflow(Builder $query, ?ProductionStatus $stage = null): Builder
    {
        $query->whereHas('approvedDesign')->withConfirmedMaterialIssue();

        if ($stage !== null) {
            return $query->atProductionStage($stage);
        }

        return $query->where(function (Builder $stages): void {
            foreach (ProductionStatus::cases() as $stage) {
                $stages->orWhere(fn (Builder $phase) => $phase->atProductionStage($stage));
            }
        });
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

    public function latestProductionHistory(): HasOne
    {
        return $this->hasOne(ProductionHistory::class)->latestOfMany();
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
