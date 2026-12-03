<?php

namespace App\Http\Controllers;

use App\Enums\StockCondition;
use App\Http\Requests\MaterialIndexRequest;
use App\Http\Requests\MaterialRequest;
use App\Models\Material;
use App\Models\StockMovement;
use App\Services\MaterialManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(MaterialIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = Material::query()->withStockCondition();

        if (($filters['status'] ?? 'active') === 'archived') {
            Gate::authorize('viewArchived', Material::class);
            $query->onlyTrashed();
        }

        if (isset($filters['q'])) {
            $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
        }

        if (isset($filters['stock'])) {
            $query->stockCondition(StockCondition::from($filters['stock']));
        }

        $materials = $query->orderBy('name')->orderBy('id')->paginate(15)->appends($filters);

        return view('materials.index', compact('materials', 'filters'));
    }

    public function create(): View
    {
        return view('materials.form', ['material' => new Material]);
    }

    public function store(MaterialRequest $request, MaterialManagement $management): RedirectResponse
    {
        $material = $management->create($request->validated());

        return to_route('materials.show', $material)->with('success', 'Bahan berhasil ditambahkan.');
    }

    public function show(Material $material): View
    {
        $material = Material::withTrashed()->withStockCondition()->withExists('activeOrderMaterials')->findOrFail($material->getKey());
        Gate::authorize('view', $material);

        $movements = null;
        if (Gate::allows('viewAny', StockMovement::class)) {
            $movements = $material->stockMovements()->visibleTo(request()->user())
                ->with(['order:id,order_code,deleted_at', 'user:id,name'])->withExists('reversal')
                ->latest('created_at')->latest('id')->limit(5)->get()
                ->each(fn (StockMovement $movement) => $movement->setRelation('material', $material));
        }

        return view('materials.show', compact('material', 'movements'));
    }

    public function edit(Material $material): View
    {
        return view('materials.form', compact('material'));
    }

    public function update(MaterialRequest $request, Material $material, MaterialManagement $management): RedirectResponse
    {
        $management->update($material, $request->validated());

        return to_route('materials.show', $material)->with('success', 'Data bahan berhasil diperbarui.');
    }

    public function archive(Material $material, MaterialManagement $management): RedirectResponse
    {
        $management->archive($material);

        return to_route('materials.show', $material)->with('success', 'Bahan berhasil diarsipkan.');
    }

    public function restore(Material $material, MaterialManagement $management): RedirectResponse
    {
        $management->restore($material);

        return to_route('materials.show', $material)->with('success', 'Bahan berhasil dipulihkan.');
    }
}
