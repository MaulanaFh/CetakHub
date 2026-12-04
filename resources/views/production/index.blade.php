@extends('layouts.app')

@section('title', 'Produksi')

@section('content')
    <x-page-heading title="Produksi" />

    <dl class="stats-grid" aria-label="Ringkasan tahap berdasarkan pencarian dan tenggat">
        @foreach ($stages as $stage)
            <x-stat-card :label="$stage->label()" :value="$summary[$stage->value]" icon="print" />
        @endforeach
    </dl>

    <form class="account-fields filter-panel sm:grid-cols-2 lg:grid-cols-3 lg:items-end" method="GET" action="{{ route('production.index') }}">
        <div>
            <label for="q">Kode atau judul pesanan</label>
            <input id="q" name="q" @error('q') aria-invalid="true" aria-describedby="error-q" @enderror type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" id="error-q" />
        </div>
        <div>
            <label for="stage">Tahap produksi</label>
            <select id="stage" name="stage" @error('stage') aria-invalid="true" aria-describedby="error-stage" @enderror>
                <option value="">Semua tahap</option>
                @foreach ($stages as $stage)
                    <option value="{{ $stage->value }}" @selected(($filters['stage'] ?? null) === $stage->value)>{{ $stage->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="stage" id="error-stage" />
        </div>
        <div>
            <label for="sort">Urutan tenggat</label>
            <select id="sort" name="sort" @error('sort') aria-invalid="true" aria-describedby="error-sort" @enderror>
                <option value="deadline_asc" @selected(($filters['sort'] ?? 'deadline_asc') === 'deadline_asc')>Terdekat dahulu</option>
                <option value="deadline_desc" @selected(($filters['sort'] ?? null) === 'deadline_desc')>Terjauh dahulu</option>
            </select>
            <x-field-error name="sort" id="error-sort" />
        </div>
        <div>
            <label for="deadline_from">Tenggat dari</label>
            <input id="deadline_from" name="deadline_from" @error('deadline_from') aria-invalid="true" aria-describedby="error-deadline_from" @enderror type="date" value="{{ $filters['deadline_from'] ?? '' }}">
            <x-field-error name="deadline_from" id="error-deadline_from" />
        </div>
        <div>
            <label for="deadline_to">Tenggat sampai</label>
            <input id="deadline_to" name="deadline_to" @error('deadline_to') aria-invalid="true" aria-describedby="error-deadline_to" @enderror type="date" value="{{ $filters['deadline_to'] ?? '' }}">
            <x-field-error name="deadline_to" id="error-deadline_to" />
        </div>
        <div class="form-actions">
            <button class="button" type="submit">Terapkan filter</button>
            @if ($filters !== [])
                <a class="button button-ghost" href="{{ route('production.index') }}">Kosongkan filter</a>
            @endif
        </div>
    </form>

    <div class="table-scroll" tabindex="0" role="region" aria-label="Antrean produksi">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Kode</th><th scope="col">Pesanan</th><th scope="col">Tenggat</th><th scope="col">Tahap</th><th scope="col">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td>{{ $order->order_code }}</td>
                        <td>{{ $order->title }}</td>
                        <td>{{ $order->deadline->format('d/m/Y') }}</td>
                        <td><x-badge :status="$order->latestProductionHistory->status" /></td>
                        <td><a href="{{ route('production.show', $order) }}">Detail produksi</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state>Tidak ada pesanan produksi yang sesuai.</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links('pagination.app') }}
@endsection
