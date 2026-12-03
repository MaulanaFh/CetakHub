<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class OperationalReports
{
    public function orders(User $actor, array $filters): array
    {
        Gate::forUser($actor)->authorize('view-order-report');

        $query = $this->period(Order::query()->includingTerminalArchives()->visibleTo($actor), 'orders.created_at', $filters);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['q'])) {
            $this->searchOrders($query, $filters['q']);
        }

        $counts = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->toBase()->pluck('total', 'status');
        $summary = $this->countsByStatus(OrderStatus::cases(), $counts);
        $completed = $summary[OrderStatus::Completed->value];
        $cancelled = $summary[OrderStatus::Cancelled->value];
        $total = array_sum($summary);
        $active = $total - $completed - $cancelled;

        $rows = $query->with('customer:id,name,deleted_at')->latest('created_at')->latest('id')
            ->paginate(15, ['id', 'order_code', 'title', 'customer_id', 'created_at', 'deadline', 'quantity', 'status', 'deleted_at'])
            ->appends($filters);

        return compact('rows', 'summary', 'total', 'active', 'completed', 'cancelled');
    }

    public function stock(User $actor, array $filters): array
    {
        Gate::forUser($actor)->authorize('view-stock-report');

        $query = $this->period(StockMovement::query()->visibleTo($actor), 'stock_movements.created_at', $filters);
        foreach (['material_id' => 'material_id', 'type' => 'type', 'movement_id' => 'id'] as $filter => $column) {
            if (isset($filters[$filter])) {
                $query->where('stock_movements.'.$column, $filters[$filter]);
            }
        }

        $totals = (clone $query)->selectRaw('type, COUNT(*) AS total')->groupBy('type')->toBase()->pluck('total', 'type');
        $counts = $this->countsByStatus(StockMovementType::cases(), $totals);
        $materialTotals = $this->stockTotals($query, $filters);

        $rows = $query->with([
            'material:id,name,unit,deleted_at',
            'user:id,name',
            'order' => fn ($order) => $order->visibleTo($actor)->select('id', 'order_code'),
            'original:id,created_at',
        ])->latest('created_at')->latest('id')
            ->paginate(15, ['id', 'created_at', 'material_id', 'user_id', 'order_id', 'reverses_id', 'type', 'quantity', 'stock_before', 'stock_after', 'notes'])
            ->appends($filters);

        $materials = Material::withTrashed()->orderBy('name')->get(['id', 'name', 'deleted_at']);

        return compact('rows', 'counts', 'materialTotals', 'materials');
    }

    public function production(User $actor, array $filters): array
    {
        Gate::forUser($actor)->authorize('view-production-report');

        $query = $this->period(ProductionHistory::query(), 'production_histories.created_at', $filters)
            ->whereHas('order', function (Builder $order) use ($actor, $filters): void {
                $order->includingTerminalArchives()->visibleTo($actor);
                if ($actor->assignedRole() === Role::Production) {
                    $order->inProductionWorkflow();
                }
                if (isset($filters['q'])) {
                    $this->searchOrders($order, $filters['q']);
                }
            });
        if (isset($filters['stage'])) {
            $query->where('status', $filters['stage']);
        }

        $totals = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->toBase()->pluck('total', 'status');
        $summary = $this->countsByStatus(ProductionStatus::cases(), $totals);
        $activities = array_sum($summary);
        $uniqueOrders = (clone $query)->distinct()->count('order_id');

        $rows = $query->with(['order:id,order_code,title,status,deleted_at', 'user:id,name'])
            ->latest('created_at')->latest('id')
            ->paginate(15, ['id', 'order_id', 'user_id', 'status', 'notes', 'created_at'])->appends($filters);

        return compact('rows', 'summary', 'activities', 'uniqueOrders');
    }

    private function period(Builder $query, string $column, array $filters): Builder
    {
        if (isset($filters['from'])) {
            $query->where($column, '>=', $filters['from'].' 00:00:00');
        }
        if (isset($filters['to']) && $filters['to'] !== '9999-12-31') {
            $end = CarbonImmutable::parse($filters['to'], config('app.timezone'))->addDay()->toDateString();
            $query->where($column, '<', $end.' 00:00:00');
        }

        return $query;
    }

    private function searchOrders(Builder $query, string $search): void
    {
        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $query->where(fn (Builder $orders) => $orders->whereRaw("orders.order_code LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("orders.title LIKE ? ESCAPE '!'", [$pattern]));
    }

    private function countsByStatus(array $statuses, Collection $totals): array
    {
        $counts = [];
        foreach ($statuses as $status) {
            $counts[$status->value] = (int) ($totals[$status->value] ?? 0);
        }

        return $counts;
    }

    private function stockTotals(Builder $query, array $filters): LengthAwarePaginator
    {
        $groups = (clone $query)->join('materials', 'materials.id', '=', 'stock_movements.material_id')
            ->select('materials.id', 'materials.name', 'materials.unit', 'materials.deleted_at')
            ->groupBy('materials.id', 'materials.name', 'materials.unit', 'materials.deleted_at')
            ->orderBy('materials.name')->orderBy('materials.id');
        $sqlite = $query->getModel()->getConnection()->getDriverName() === 'sqlite';

        foreach (StockMovementType::cases() as $type) {
            $name = $type->value;
            if ($sqlite) {
                // Recover the exact thousandths of each stored quantity before summing integers.
                $units = 'CAST(ROUND(stock_movements.quantity * 1000) AS INTEGER)';
                $groups->selectRaw("SUM(CASE WHEN stock_movements.type = ? THEN $units / 1000 ELSE 0 END) AS {$name}_whole", [$name])
                    ->selectRaw("SUM(CASE WHEN stock_movements.type = ? THEN $units % 1000 ELSE 0 END) AS {$name}_fraction", [$name]);
            } else {
                $groups->selectRaw("SUM(CASE WHEN stock_movements.type = ? THEN stock_movements.quantity ELSE 0 END) AS {$name}_total", [$name]);
            }
        }

        return $groups->toBase()->paginate(10, ['*'], 'material_page')->appends($filters)
            ->through(function (object $group) use ($sqlite): object {
                foreach (StockMovementType::cases() as $type) {
                    $name = $type->value;
                    $total = $sqlite
                        ? BigDecimal::of($group->{$name.'_whole'})->plus(BigDecimal::ofUnscaledValue($group->{$name.'_fraction'}, 3))
                        : BigDecimal::of($group->{$name.'_total'});
                    $group->{$name.'_total'} = (string) $total->toScale(3);
                }

                return $group;
            });
    }
}
