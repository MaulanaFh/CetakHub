@extends('layouts.app')

@section('title', 'Persediaan Bahan')

@section('content')
    <x-page-heading title="Persediaan Bahan">
        @can('manage', \App\Models\Material::class)
            <a class="button" href="{{ route('materials.create') }}"><x-icon name="plus" /> Tambah Bahan</a>
        @endcan
    </x-page-heading>

    <form class="account-fields filter-panel sm:grid-cols-2 lg:grid-cols-4 lg:items-end" method="GET" action="{{ route('materials.index') }}">
        <div>
            <label for="q">Nama bahan</label>
            <input id="q" name="q" @error('q') aria-invalid="true" aria-describedby="error-q" @enderror type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" id="error-q" />
        </div>
        @can('viewArchived', \App\Models\Material::class)
            <div>
                <label for="status">Status bahan</label>
                <select id="status" name="status" @error('status') aria-invalid="true" aria-describedby="error-status" @enderror>
                    <option value="active" @selected(($filters['status'] ?? 'active') === 'active')>Aktif</option>
                    <option value="archived" @selected(($filters['status'] ?? null) === 'archived')>Diarsipkan</option>
                </select>
                <x-field-error name="status" id="error-status" />
            </div>
        @endcan
        <div>
            <label for="stock">Kondisi stok</label>
            <select id="stock" name="stock" @error('stock') aria-invalid="true" aria-describedby="error-stock" @enderror>
                <option value="">Semua kondisi</option>
                @foreach (\App\Enums\StockCondition::cases() as $condition)
                    <option value="{{ $condition->value }}" @selected(($filters['stock'] ?? '') === $condition->value)>
                        {{ $condition->label() }}{{ $condition === \App\Enums\StockCondition::Low ? ' (termasuk habis)' : '' }}
                    </option>
                @endforeach
            </select>
            <x-field-error name="stock" id="error-stock" />
        </div>
        <div><button class="button" type="submit">Terapkan filter</button></div>
    </form>

    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar persediaan bahan">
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
                        <td><x-badge :label="$material->trashed() ? 'Diarsipkan' : 'Aktif'" :tone="$material->trashed() ? 'slate' : 'green'" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state>Tidak ada bahan yang cocok dengan filter.</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $materials->links('pagination.app') }}
@endsection
