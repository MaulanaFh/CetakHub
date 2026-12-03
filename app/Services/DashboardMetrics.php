<?php

namespace App\Services;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockCondition;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardMetrics
{
    private const PREVIEW_LIMIT = 5;

    public function for(User $actor): array
    {
        $gate = Gate::forUser($actor);
        $gate->authorize('viewAny', Order::class);

        $role = $actor->assignedRole();
        $today = today(config('app.timezone'))->toImmutable();
        $deadlineEnd = $today->addDays(max(0, config('dashboard.deadline_days')));
        $orders = Order::query()->visibleTo($actor);
        $operations = in_array($role, [Role::Owner, Role::Admin], true);

        $work = match ($role) {
            Role::Designer => (clone $orders)->whereIn('status', [OrderStatus::Pending, OrderStatus::InDesign, OrderStatus::WaitingApproval]),
            Role::Inventory => (clone $orders)->where('status', OrderStatus::WaitingMaterial)->whereHas('approvedDesign'),
            Role::Production => (clone $orders)->inProductionWorkflow(),
            default => clone $orders,
        };

        $workLabel = match ($role) {
            Role::Designer => 'Pekerjaan desain',
            Role::Inventory => 'Pesanan menunggu bahan',
            Role::Production => 'Pekerjaan produksi',
            default => 'Pesanan aktif',
        };
        $orderListUrl = match ($role) {
            Role::Production => route('production.index'),
            Role::Inventory => route('orders.index', ['status' => OrderStatus::WaitingMaterial->value]),
            default => route('orders.index'),
        };

        $activeWork = $work->active();
        $deadlineCounts = $this->deadlineCounts($activeWork, $today, $deadlineEnd);
        $priorityOrders = $this->priorityOrders($activeWork, $today, $deadlineEnd, $role);
        $cards = [
            'active' => ['label' => $workLabel, 'total' => (int) $deadlineCounts->active_count, 'tone' => 'normal'],
            'due_soon' => ['label' => 'Mendekati tenggat', 'total' => (int) $deadlineCounts->due_soon, 'tone' => 'warning'],
            'overdue' => ['label' => 'Terlambat', 'total' => (int) $deadlineCounts->overdue, 'tone' => 'late'],
        ];

        $distribution = null;
        if ($operations) {
            $allStatuses = (clone $orders)->withTrashed()->where(fn (Builder $history) => $history
                ->whereNull('deleted_at')->orWhereIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]));
            $distribution = $this->orderStatusCounts($allStatuses);
            $cards['completed'] = ['label' => 'Pesanan selesai (semua periode)', 'total' => $distribution[OrderStatus::Completed->value], 'tone' => 'done'];
            if ($role === Role::Admin) {
                $cards['waiting_approval'] = ['label' => 'Menunggu persetujuan desain', 'total' => $distribution[OrderStatus::WaitingApproval->value], 'tone' => 'normal'];
            }
        }

        if ($role === Role::Designer) {
            $designCounts = $this->orderStatusCounts($activeWork);
            $revisions = (clone $activeWork)->where('status', OrderStatus::InDesign)
                ->whereHas('latestDesignRevision', fn (Builder $design) => $design->where('design_revisions.approval_status', DesignApprovalStatus::RevisionNeeded))
                ->count();
            unset($cards['active']);
            $cards = [
                'design_queue' => ['label' => 'Antrean desain baru', 'total' => $designCounts[OrderStatus::Pending->value], 'tone' => 'normal'],
                'in_design' => ['label' => 'Dalam desain', 'total' => $designCounts[OrderStatus::InDesign->value], 'tone' => 'normal'],
                'waiting_approval' => ['label' => 'Menunggu persetujuan', 'total' => $designCounts[OrderStatus::WaitingApproval->value], 'tone' => 'normal'],
                'revision_needed' => ['label' => 'Perlu revisi', 'total' => $revisions, 'tone' => 'warning'],
            ] + $cards;
        }

        $stock = null;
        if (($operations || $role === Role::Inventory) && $gate->allows('viewAny', Material::class)) {
            $stock = $this->lowStock();
            $cards['low_stock'] = ['label' => 'Bahan stok rendah', 'total' => $stock['count'], 'tone' => 'warning'];
            if ($role === Role::Inventory) {
                $cards['empty_stock'] = ['label' => 'Bahan stok habis', 'total' => $stock['empty'], 'tone' => 'late'];
            }
        }

        $production = $gate->allows('viewAny', ProductionHistory::class)
            ? $this->productionCounts($orders)
            : null;
        $movements = ($operations || $role === Role::Inventory) && $gate->allows('viewAny', StockMovement::class)
            ? $this->recentStockMovements($actor)
            : null;
        $activity = $operations ? $this->recentActivity($actor, $orders, $production !== null, $movements) : null;

        return [
            'actor' => $actor,
            'today' => $today,
            'deadlineEnd' => $deadlineEnd,
            'workLabel' => $workLabel,
            'orderListUrl' => $orderListUrl,
            'cards' => $cards,
            'priorityOrders' => $priorityOrders,
            'distribution' => $distribution,
            'distributionTotal' => $distribution === null ? null : array_sum($distribution),
            'stock' => $stock,
            'production' => $production,
            'movements' => $role === Role::Inventory ? $movements : null,
            'activity' => $activity,
        ];
    }

    private function deadlineCounts(Builder $work, CarbonImmutable $today, CarbonImmutable $end): object
    {
        return (clone $work)->selectRaw(
            'COUNT(*) AS active_count, COUNT(CASE WHEN deadline < ? THEN 1 END) AS overdue,
             COUNT(CASE WHEN deadline BETWEEN ? AND ? THEN 1 END) AS due_soon',
            [$today->toDateString(), $today->toDateString(), $end->toDateString()],
        )->toBase()->first();
    }

    private function priorityOrders(Builder $work, CarbonImmutable $today, CarbonImmutable $end, Role $role): Collection
    {
        $detailRoute = $role === Role::Production ? 'production.show' : 'orders.show';

        return (clone $work)->where('deadline', '<=', $end->toDateString())
            ->orderBy('deadline')->orderBy('id')->limit(self::PREVIEW_LIMIT)
            ->get(['id', 'order_code', 'title', 'status', 'deadline'])
            ->map(function (Order $order) use ($today, $detailRoute): array {
                $deadline = CarbonImmutable::parse($order->deadline->toDateString(), $today->timezone);
                $days = (int) $today->diffInDays($deadline);

                return [
                    'code' => $order->order_code,
                    'title' => $order->title,
                    'status' => $order->status->label(),
                    'deadline' => $deadline,
                    'days' => $days,
                    'url' => route($detailRoute, $order),
                ];
            });
    }

    private function orderStatusCounts(Builder $orders): array
    {
        $counts = (clone $orders)->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->toBase()->pluck('total', 'status');

        return $this->statusCounts(OrderStatus::cases(), $counts);
    }

    private function productionCounts(Builder $orders): array
    {
        $latestStage = ProductionHistory::query()->select('status')
            ->whereColumn('production_histories.order_id', 'orders.id')->latest('id')->limit(1);
        $eligibleOrders = (clone $orders)->inProductionWorkflow()->selectSub($latestStage, 'stage');
        $counts = DB::query()->fromSub($eligibleOrders->toBase(), 'eligible_orders')
            ->selectRaw('stage, COUNT(*) AS total')->groupBy('stage')->pluck('total', 'stage');

        return $this->statusCounts(ProductionStatus::cases(), $counts);
    }

    private function statusCounts(array $statuses, Collection $counts): array
    {
        $result = [];
        foreach ($statuses as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    private function lowStock(): array
    {
        $query = Material::query()->stockCondition(StockCondition::Low);
        $totals = (clone $query)->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN current_stock = 0 THEN 1 END) AS empty_total')
            ->toBase()->first();

        return [
            'count' => (int) $totals->total,
            'empty' => (int) $totals->empty_total,
            'materials' => $query->withStockCondition()->orderByRaw('CASE WHEN current_stock = 0 THEN 0 ELSE 1 END')
                ->orderBy('name')->orderBy('id')->limit(self::PREVIEW_LIMIT)->get(),
        ];
    }

    private function recentStockMovements(User $actor): Collection
    {
        return StockMovement::query()->visibleTo($actor)->with('material:id,name,unit')
            ->latest('created_at')->latest('id')->limit(self::PREVIEW_LIMIT)
            ->get(['id', 'material_id', 'type', 'quantity', 'created_at']);
    }

    private function recentActivity(User $actor, Builder $orders, bool $viewProduction, ?Collection $movements): Collection
    {
        $events = (clone $orders)->withTrashed()->latest('created_at')->latest('id')->limit(self::PREVIEW_LIMIT)
            ->get(['id', 'order_code', 'title', 'created_at'])
            ->map(fn (Order $order) => [
                'label' => 'Pesanan dibuat', 'detail' => $order->order_code.' · '.$order->title,
                'at' => $order->created_at, 'url' => route('orders.show', $order),
            ]);

        $decisions = DesignRevision::query()->whereHas('order', fn (Builder $related) => $related->visibleTo($actor))
            ->whereNotNull('reviewed_at')->whereIn('approval_status', [DesignApprovalStatus::Approved, DesignApprovalStatus::RevisionNeeded])
            ->with('order:id,order_code,title')->latest('reviewed_at')->latest('id')->limit(self::PREVIEW_LIMIT)
            ->get(['id', 'order_id', 'approval_status', 'reviewed_at'])
            ->map(fn (DesignRevision $revision) => [
                'label' => 'Desain · '.$revision->approval_status->label(), 'detail' => $revision->order->order_code.' · '.$revision->order->title,
                'at' => $revision->reviewed_at, 'url' => route('orders.show', $revision->order),
            ]);
        $events = $events->concat($decisions);

        if ($viewProduction) {
            $production = ProductionHistory::query()
                ->whereHas('order', fn (Builder $related) => $related->visibleTo($actor)->inProductionWorkflow())
                ->with('order:id,order_code,title')->latest('created_at')->latest('id')->limit(self::PREVIEW_LIMIT)
                ->get(['id', 'order_id', 'status', 'created_at'])
                ->map(fn (ProductionHistory $entry) => [
                    'label' => 'Produksi · '.$entry->status->label(), 'detail' => $entry->order->order_code.' · '.$entry->order->title,
                    'at' => $entry->created_at, 'url' => route('production.show', $entry->order),
                ]);
            $events = $events->concat($production);
        }

        if ($movements !== null) {
            $events = $events->concat($movements->map(fn (StockMovement $entry) => [
                'label' => $entry->type->label(), 'detail' => $entry->material->name.' · '.$entry->quantity.' '.$entry->material->unit,
                'at' => $entry->created_at, 'url' => route('stock-movements.index', ['material_id' => $entry->material_id]),
            ]));
        }

        return $events->sortByDesc(fn (array $event) => $event['at']->getTimestamp())->take(self::PREVIEW_LIMIT)->values();
    }
}
