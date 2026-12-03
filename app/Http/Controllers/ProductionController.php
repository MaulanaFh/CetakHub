<?php

namespace App\Http\Controllers;

use App\Enums\ProductionStatus;
use App\Http\Requests\ProductionIndexRequest;
use App\Http\Requests\ProductionTransitionRequest;
use App\Models\Order;
use App\Models\ProductionHistory;
use App\Services\ProductionManagement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function index(ProductionIndexRequest $request): View
    {
        $filters = array_filter($request->validated(), fn ($value) => $value !== null);
        $query = Order::query()->visibleTo($request->user());

        if (isset($filters['q'])) {
            $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("order_code LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("title LIKE ? ESCAPE '!'", [$pattern]));
        }

        foreach (['deadline_from' => '>=', 'deadline_to' => '<='] as $filter => $operator) {
            if (isset($filters[$filter])) {
                $query->where('deadline', $operator, $filters[$filter]);
            }
        }

        $stages = ProductionStatus::cases();
        $summary = [];
        foreach ($stages as $stage) {
            $summary[$stage->value] = (clone $query)->inProductionWorkflow($stage)->count();
        }

        $selectedStage = isset($filters['stage']) ? ProductionStatus::from($filters['stage']) : null;
        $direction = ($filters['sort'] ?? null) === 'deadline_desc' ? 'desc' : 'asc';
        $orders = $query->inProductionWorkflow($selectedStage)->with('latestProductionHistory')
            ->orderBy('deadline', $direction)->orderBy('id')->paginate(15)->appends($filters);

        return view('production.index', compact('orders', 'filters', 'stages', 'summary'));
    }

    public function show(Order $order): View
    {
        $order = Order::withTrashed()->inProductionWorkflow()->with([
            'approvedDesign',
            'stockMovements.material',
            'productionHistories' => fn ($history) => $history->orderBy('id')->with('user:id,name'),
        ])->findOrFail($order->getKey());

        $current = $order->productionHistories->last();
        $next = ! $order->trashed() && Gate::allows('advance', [ProductionHistory::class, $order]) ? $current->status->next() : null;
        $action = match ($next) {
            ProductionStatus::Printing => 'production.start-printing',
            ProductionStatus::Finishing => 'production.start-finishing',
            ProductionStatus::Completed => 'production.complete',
            default => null,
        };

        return view('production.show', compact('order', 'current', 'next', 'action'));
    }

    public function startPrinting(ProductionTransitionRequest $request, Order $order, ProductionManagement $management): RedirectResponse
    {
        return $this->advance($request, $order, $management, ProductionStatus::Printing, 'Proses cetak dimulai.');
    }

    public function startFinishing(ProductionTransitionRequest $request, Order $order, ProductionManagement $management): RedirectResponse
    {
        return $this->advance($request, $order, $management, ProductionStatus::Finishing, 'Finishing dimulai.');
    }

    public function complete(ProductionTransitionRequest $request, Order $order, ProductionManagement $management): RedirectResponse
    {
        return $this->advance($request, $order, $management, ProductionStatus::Completed, 'Produksi pesanan selesai.');
    }

    private function advance(ProductionTransitionRequest $request, Order $order, ProductionManagement $management, ProductionStatus $stage, string $message): RedirectResponse
    {
        $management->advance($order, $request->user(), $stage, (int) $request->validated('history_id'), $request->validated('notes'));

        return to_route('production.show', $order)->with('success', $message);
    }
}
