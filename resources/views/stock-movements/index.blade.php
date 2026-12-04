@extends('layouts.app')

@section('title', 'Pergerakan Stok')

@section('content')
    <x-page-heading title="Pergerakan Stok">
        @can('manage', \App\Models\StockMovement::class)
            <div class="form-actions">
                <a class="button" href="{{ route('stock-movements.create', 'in') }}">Catat stok masuk</a>
                <a class="button button-secondary" href="{{ route('stock-movements.create', 'out') }}">Catat stok keluar</a>
            </div>
        @endcan
    </x-page-heading>
    <form class="account-fields filter-panel sm:grid-cols-2 lg:grid-cols-3 lg:items-end" method="GET" action="{{ route('stock-movements.index') }}">
        <div>
            <label for="q">Cari bahan, pesanan, atau alasan</label>
            <input id="q" name="q" @error('q') aria-invalid="true" aria-describedby="error-q" @enderror type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" id="error-q" />
        </div>
        <div>
            <label for="material_id">Bahan</label>
            <select id="material_id" name="material_id" @error('material_id') aria-invalid="true" aria-describedby="error-material_id" @enderror>
                <option value="">Semua bahan</option>
                @foreach ($materials as $material)
                    <option value="{{ $material->id }}" @selected(($filters['material_id'] ?? null) == $material->id)>{{ $material->name }}{{ $material->trashed() ? ' (Arsip)' : '' }}</option>
                @endforeach
            </select>
            <x-field-error name="material_id" id="error-material_id" />
        </div>
        <div>
            <label for="type">Jenis</label>
            <select id="type" name="type" @error('type') aria-invalid="true" aria-describedby="error-type" @enderror>
                <option value="">Semua jenis</option>
                @foreach (\App\Enums\StockMovementType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="type" id="error-type" />
        </div>
        <div>
            <label for="from">Tanggal awal</label>
            <input id="from" name="from" @error('from') aria-invalid="true" aria-describedby="error-from" @enderror type="date" value="{{ $filters['from'] ?? '' }}">
            <x-field-error name="from" id="error-from" />
        </div>
        <div>
            <label for="to">Tanggal akhir</label>
            <input id="to" name="to" @error('to') aria-invalid="true" aria-describedby="error-to" @enderror type="date" value="{{ $filters['to'] ?? '' }}">
            <x-field-error name="to" id="error-to" />
        </div>
        <div>
            <label for="order_code">Kode pesanan</label>
            <input id="order_code" name="order_code" @error('order_code') aria-invalid="true" aria-describedby="error-order_code" @enderror value="{{ $filters['order_code'] ?? '' }}" maxlength="255">
            <x-field-error name="order_code" id="error-order_code" />
        </div>
        <div><button class="button" type="submit">Terapkan filter</button></div>
    </form>
    @include('stock-movements.table', ['showMaterial' => true])
    {{ $movements->links('pagination.app') }}
@endsection
