@extends('layouts.app')

@section('title', 'Pergerakan Stok')

@section('content')
    <div class="account-heading">
        <h1>Pergerakan Stok</h1>
        @can('manage', \App\Models\StockMovement::class)
            <div class="form-actions">
                <a class="button" href="{{ route('stock-movements.create', 'in') }}">Catat stok masuk</a>
                <a class="button button-secondary" href="{{ route('stock-movements.create', 'out') }}">Catat stok keluar</a>
            </div>
        @endcan
    </div>
    <form class="account-fields sm:grid-cols-2 lg:grid-cols-3 lg:items-end" method="GET" action="{{ route('stock-movements.index') }}">
        <div>
            <label for="q">Cari bahan, pesanan, atau alasan</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" />
        </div>
        <div>
            <label for="material_id">Bahan</label>
            <select id="material_id" name="material_id">
                <option value="">Semua bahan</option>
                @foreach ($materials as $material)
                    <option value="{{ $material->id }}" @selected(($filters['material_id'] ?? null) == $material->id)>{{ $material->name }}{{ $material->trashed() ? ' (Arsip)' : '' }}</option>
                @endforeach
            </select>
            <x-field-error name="material_id" />
        </div>
        <div>
            <label for="type">Jenis</label>
            <select id="type" name="type">
                <option value="">Semua jenis</option>
                @foreach (\App\Enums\StockMovementType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="type" />
        </div>
        <div>
            <label for="from">Tanggal awal</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
            <x-field-error name="from" />
        </div>
        <div>
            <label for="to">Tanggal akhir</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
            <x-field-error name="to" />
        </div>
        <div>
            <label for="order_code">Kode pesanan</label>
            <input id="order_code" name="order_code" value="{{ $filters['order_code'] ?? '' }}" maxlength="255">
            <x-field-error name="order_code" />
        </div>
        <div><button class="button" type="submit">Terapkan filter</button></div>
    </form>
    @include('stock-movements.table', ['showMaterial' => true])
    {{ $movements->links() }}
@endsection
