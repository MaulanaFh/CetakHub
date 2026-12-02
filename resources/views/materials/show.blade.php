@extends('layouts.app')

@section('title', 'Detail Bahan')

@section('content')
    <section class="account-card" aria-labelledby="material-title">
        <h1 id="material-title">{{ $material->name }}</h1>
        @include('materials.stock-condition')
        <dl class="account-details">
            <dt>Satuan</dt><dd>{{ $material->unit }}</dd>
            <dt>Saldo stok</dt><dd>{{ $material->current_stock }}</dd>
            <dt>Batas minimum</dt><dd>{{ $material->minimum_stock }}</dd>
            <dt>Status</dt><dd>{{ $material->trashed() ? 'Diarsipkan' : 'Aktif' }}</dd>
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
                    @if ($material->stock_condition === \App\Enums\StockCondition::Empty)
                        <form method="POST" action="{{ route('materials.archive', $material) }}" onsubmit="return confirm('Arsipkan bahan ini?')">
                            @csrf
                            @method('PATCH')
                            <button class="button button-secondary" type="submit">Arsipkan Bahan</button>
                        </form>
                    @else
                        <span class="text-sm">Bahan dapat diarsipkan saat saldo stok nol.</span>
                    @endif
                @endif
            @endcan
            <a href="{{ route('materials.index', ['status' => $material->trashed() ? 'archived' : 'active']) }}">Kembali ke daftar</a>
        </div>
    </section>
@endsection
