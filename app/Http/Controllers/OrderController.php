<?php

namespace App\Http\Controllers;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\OrderIndexRequest;
use App\Http\Requests\OrderRequest;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Services\CustomerOrderLifecycle;
use App\Services\OrderManagement;
use App\Services\OrderMaterialManagement;
use App\Support\StockQuantity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = Order::query()->visibleTo($request->user())->with('customer:id,name');

        if (($filters['archive'] ?? null) === 'archived') {
            $query->onlyTrashed();
        }

        if (isset($filters['q'])) {
            $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("order_code LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('customer', fn (Builder $customer) => $customer->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
        }

        foreach (['status' => ['status', '='], 'deadline_from' => ['deadline', '>='], 'deadline_to' => ['deadline', '<=']] as $key => [$column, $operator]) {
            if (isset($filters[$key])) {
                $query->where($column, $operator, $filters[$key]);
            }
        }

        $orders = $query->latest('id')->paginate(15)->appends($filters);

        return view('orders.index', ['orders' => $orders, 'filters' => $filters, 'statuses' => OrderStatus::cases()]);
    }

    public function create(): View
    {
        return $this->form(new Order);
    }

    public function store(OrderRequest $request, CustomerOrderLifecycle $lifecycle): RedirectResponse
    {
        $order = $lifecycle->createOrder((int) $request->validated('customer_id'), $request->user(), $request->safe()->except('customer_id'));

        return to_route('orders.show', $order)->with('success', 'Pesanan berhasil dicatat.');
    }

    public function show(Request $request, Order $order): View
    {
        $order->load('customer:id,name,deleted_at');
        $canViewHistory = Gate::allows('viewHistory', [DesignRevision::class, $order]);
        $revisions = collect();
        $inventoryStatus = null;

        if ($canViewHistory) {
            $revisions = $order->designRevisions()->with(['uploader:id,name', 'reviewer:id,name'])
                ->orderByDesc('version')->get();
        } elseif ($request->user()->assignedRole() === Role::Production) {
            $final = $order->approvedDesign()->with(['uploader:id,name', 'reviewer:id,name'])->first();
            $revisions = collect($final ? [$final->setRelation('order', $order)] : []);
        } elseif ($request->user()->assignedRole() === Role::Inventory) {
            $inventoryStatus = $order->latestDesignRevision()->first(['design_revisions.id', 'approval_status'])?->approval_status;
        }

        $requirements = null;
        $choices = collect();
        $snapshot = null;
        $shortages = [];

        if (Gate::allows('view', [OrderMaterial::class, $order])) {
            $requirements = $order->orderMaterials()->with('material')->orderBy('material_id')->get();
            if (Gate::allows('manage', [OrderMaterial::class, $order])
                && ! $order->trashed() && $order->status === OrderStatus::WaitingMaterial
                && $inventoryStatus === DesignApprovalStatus::Approved) {
                $approved = $order->approvedDesign()->first();
                if ($approved !== null) {
                    $choices = Material::query()->whereKeyNot($requirements->pluck('material_id')->all())->orderBy('name')->get();
                    $snapshot = OrderMaterialManagement::snapshot($requirements, $approved->getKey());
                }
            }

            foreach ($requirements as $row) {
                $available = $row->material->trashed() ? 0 : StockQuantity::units($row->material->current_stock);
                $shortages[$row->id] = max(0, StockQuantity::units($row->quantity) - $available);
            }
        }

        $productionStage = null;
        if (in_array($order->status, [OrderStatus::ReadyProduction, OrderStatus::InProduction, OrderStatus::Completed], true)) {
            $productionStage = Order::withTrashed()->inProductionWorkflow()->whereKey($order->getKey())
                ->with('latestProductionHistory')->first()?->latestProductionHistory?->status;
        }

        return view('orders.show', compact(
            'order', 'canViewHistory', 'revisions', 'inventoryStatus', 'requirements', 'choices', 'snapshot', 'shortages', 'productionStage',
        ));
    }

    public function edit(Order $order): View
    {
        abort_if($order->trashed() || $order->status->isTerminal(), 403);

        return $this->form($order);
    }

    public function update(OrderRequest $request, Order $order, OrderManagement $management): RedirectResponse
    {
        $management->update($order, $request->validated());

        return to_route('orders.show', $order)->with('success', 'Pesanan berhasil diperbarui.');
    }

    public function startDesign(Order $order, OrderManagement $management): RedirectResponse
    {
        $management->startDesign($order);

        return to_route('orders.show', $order)->with('success', 'Proses desain dimulai.');
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderManagement $management): RedirectResponse
    {
        $management->cancel($order, $request->user(), $request->validated('cancellation_reason'));

        return to_route('orders.show', $order)->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function archive(Order $order, OrderManagement $management): RedirectResponse
    {
        $management->archive($order);

        return to_route('orders.show', $order)->with('success', 'Pesanan berhasil diarsipkan.');
    }

    public function restore(Order $order, OrderManagement $management): RedirectResponse
    {
        $management->restore($order);

        return to_route('orders.show', $order)->with('success', 'Pesanan berhasil dipulihkan.');
    }

    private function form(Order $order): View
    {
        $editSpecs = ! $order->exists || $order->canEditSpecifications();
        $customers = $editSpecs ? Customer::query()->orderBy('name')->get(['id', 'name']) : collect();

        return view('orders.form', compact('order', 'editSpecs', 'customers'));
    }
}
