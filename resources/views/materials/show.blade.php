@extends('layouts.app')

@section('title', 'Detail Bahan')

@section('content')
    <x-breadcrumb :href="route('materials.index')" label="Persediaan" current="Detail bahan" />
    <section class="account-card" aria-labelledby="material-title">
        <h1 id="material-title">{{ $material->name }}</h1>
        @include('materials.stock-condition')
        <dl class="account-details">
            <dt>Satuan</dt><dd>{{ $material->unit }}</dd>
            <dt>Saldo stok</dt><dd>{{ $material->current_stock }}</dd>
            <dt>Batas minimum</dt><dd>{{ $material->minimum_stock }}</dd>
            <dt>Status</dt><dd><x-badge :label="$material->trashed() ? 'Diarsipkan' : 'Aktif'" :tone="$material->trashed() ? 'slate' : 'green'" /></dd>
        </dl>
        <x-field-error name="material" />
        <div class="form-actions">
            @can('manage', \App\Models\Material::class)
                @if ($material->trashed())
                    <form method="POST" action="{{ route('materials.restore', $material) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button button-secondary" type="submit">Pulihkan Bahan</button>
                    </form>
                @else
                    <a class="button" href="{{ route('materials.edit', $material) }}">Edit Bahan</a>
                    @if ($material->stock_condition !== \App\Enums\StockCondition::Empty)
                        <span class="text-sm">Bahan dapat diarsipkan saat saldo stok nol.</span>
                    @elseif ($material->active_order_materials_exists)
                        <span class="text-sm">Bahan masih dibutuhkan oleh pesanan aktif.</span>
                    @else
                        <form method="POST" action="{{ route('materials.archive', $material) }}" data-confirm="Arsipkan bahan ini?">
                            @csrf
                            @method('PATCH')
                            <button class="button button-danger" type="submit">Arsipkan Bahan</button>
                        </form>
                    @endif
                @endif
            @endcan
            <a class="button button-ghost" href="{{ route('materials.index', ['status' => $material->trashed() ? 'archived' : 'active']) }}">Kembali ke daftar</a>
        </div>
    </section>
    @if ($movements !== null)
        <section class="account-card mt-6" aria-labelledby="recent-movements">
            <h2 id="recent-movements">Pergerakan stok terbaru</h2>
            @include('stock-movements.table', ['showMaterial' => false])
            <a href="{{ route('stock-movements.index', ['material_id' => $material->id]) }}">Lihat seluruh pergerakan bahan</a>
        </section>
    @endif
@endsection
