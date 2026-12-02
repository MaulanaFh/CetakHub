@extends('layouts.app')

@section('title', 'Persediaan Bahan')

@section('content')
    <div class="account-heading">
        <h1>Persediaan Bahan</h1>
        @can('manage', \App\Models\Material::class)
            <a class="button" href="{{ route('materials.create') }}">Tambah Bahan</a>
        @endcan
    </div>

    <form class="account-fields sm:grid-cols-2 lg:grid-cols-4 lg:items-end" method="GET" action="{{ route('materials.index') }}">
        <div>
            <label for="q">Nama bahan</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" />
        </div>
        @can('viewArchived', \App\Models\Material::class)
            <div>
                <label for="status">Status bahan</label>
                <select id="status" name="status">
                    <option value="active" @selected(($filters['status'] ?? 'active') === 'active')>Aktif</option>
                    <option value="archived" @selected(($filters['status'] ?? null) === 'archived')>Diarsipkan</option>
                </select>
                <x-field-error name="status" />
            </div>
        @endcan
        <div>
            <label for="stock">Kondisi stok</label>
            <select id="stock" name="stock">
                <option value="">Semua kondisi</option>
                @foreach (\App\Enums\StockCondition::cases() as $condition)
                    <option value="{{ $condition->value }}" @selected(($filters['stock'] ?? '') === $condition->value)>
                        {{ $condition->label() }}{{ $condition === \App\Enums\StockCondition::Low ? ' (termasuk habis)' : '' }}
                    </option>
                @endforeach
            </select>
            <x-field-error name="stock" />
        </div>
        <div><button class="button" type="submit">Terapkan filter</button></div>
    </form>

    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr>
                    <th scope="col">Bahan</th><th scope="col">Satuan</th><th scope="col">Saldo stok</th>
                    <th scope="col">Batas minimum</th><th scope="col">Kondisi stok</th><th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materials as $material)
                    <tr>
                        <td><a href="{{ route('materials.show', $material) }}">{{ $material->name }}</a></td>
                        <td>{{ $material->unit }}</td>
                        <td>{{ $material->current_stock }}</td>
                        <td>{{ $material->minimum_stock }}</td>
                        <td>@include('materials.stock-condition')</td>
                        <td>{{ $material->trashed() ? 'Diarsipkan' : 'Aktif' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Tidak ada bahan yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $materials->links() }}
@endsection
