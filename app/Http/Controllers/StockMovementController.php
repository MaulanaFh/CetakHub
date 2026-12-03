<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Http\Requests\StockMovementIndexRequest;
use App\Http\Requests\StockTransactionRequest;
use App\Models\Material;
use App\Models\StockMovement;
use App\Services\StockLedger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function index(StockMovementIndexRequest $request): View
    {
        $filters = array_filter($request->validated(), fn ($value) => $value !== null);
        $actor = $request->user();
        $query = StockMovement::query()->visibleTo($actor)
            ->with(['material:id,name,unit,deleted_at', 'order:id,order_code,deleted_at', 'user:id,name'])
            ->withExists('reversal');

        foreach (['material_id', 'type'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        if (isset($filters['from'])) {
            $query->where('created_at', '>=', $filters['from'].' 00:00:00');
        }
        if (isset($filters['to'])) {
            $query->where('created_at', '<=', $filters['to'].' 23:59:59');
        }
        if (isset($filters['order_code'])) {
            $query->whereHas('order', fn (Builder $order) => $order->where('order_code', $filters['order_code']));
        }
        if (isset($filters['q'])) {
            $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("notes LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('material', fn (Builder $materials) => $materials->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]))
                ->orWhereHas('order', fn (Builder $orders) => $orders->whereRaw("order_code LIKE ? ESCAPE '!'", [$pattern])));
        }

        $movements = $query->latest('created_at')->latest('id')->paginate(15)->appends($filters);
        $materials = Material::withTrashed()
            ->when($actor->assignedRole() === Role::Production, fn (Builder $materials) => $materials
                ->whereHas('stockMovements', fn (Builder $movements) => $movements->visibleTo($actor)))
            ->orderBy('name')->get(['id', 'name', 'deleted_at']);

        return view('stock-movements.index', compact('movements', 'materials', 'filters'));
    }

    public function create(StockMovementType $type): View
    {
        $materials = Material::query()->orderBy('name')->get(['id', 'name', 'unit', 'current_stock']);
        $token = (string) Str::uuid();

        return view('stock-movements.form', compact('type', 'materials', 'token'));
    }

    public function store(StockTransactionRequest $request, StockLedger $ledger): RedirectResponse
    {
        $created = $ledger->record($request->user(), (int) $request->validated('material_id'), $request->validated());

        return to_route('stock-movements.index')->with('success', $created
            ? 'Pergerakan stok berhasil dicatat.'
            : 'Pergerakan stok ini sudah tercatat.');
    }

    public function correction(StockMovement $stockMovement): View
    {
        abort_if(! $stockMovement->canBeReversed() || $stockMovement->reversal()->exists() || $stockMovement->material->trashed(), 403);
        $type = $stockMovement->type->reverse();
        $token = (string) Str::uuid();

        return view('stock-movements.form', compact('stockMovement', 'type', 'token'));
    }

    public function reverse(StockTransactionRequest $request, StockMovement $stockMovement, StockLedger $ledger): RedirectResponse
    {
        $created = $ledger->reverse($request->user(), $stockMovement, $request->validated());

        return to_route('stock-movements.index')->with('success', $created
            ? 'Koreksi berhasil dicatat sebagai transaksi pembalikan.'
            : 'Koreksi ini sudah tercatat.');
    }
}
