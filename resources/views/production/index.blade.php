@extends('layouts.app')

@section('title', 'Produksi')

@section('content')
    <h1>Produksi</h1>

    <dl class="my-4 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan tahap berdasarkan pencarian dan tenggat">
        @foreach ($stages as $stage)
            <div class="rounded-lg border border-slate-200 bg-white px-4 py-3">
                <dt class="text-sm">{{ $stage->label() }}</dt>
                <dd class="mt-1 text-xl font-semibold">{{ $summary[$stage->value] }}</dd>
            </div>
        @endforeach
    </dl>

    <form class="account-fields sm:grid-cols-2 lg:grid-cols-3 lg:items-end" method="GET" action="{{ route('production.index') }}">
        <div>
            <label for="q">Kode atau judul pesanan</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" />
        </div>
        <div>
            <label for="stage">Tahap produksi</label>
            <select id="stage" name="stage">
                <option value="">Semua tahap</option>
                @foreach ($stages as $stage)
                    <option value="{{ $stage->value }}" @selected(($filters['stage'] ?? null) === $stage->value)>{{ $stage->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="stage" />
        </div>
        <div>
            <label for="sort">Urutan tenggat</label>
            <select id="sort" name="sort">
                <option value="deadline_asc" @selected(($filters['sort'] ?? 'deadline_asc') === 'deadline_asc')>Terdekat dahulu</option>
                <option value="deadline_desc" @selected(($filters['sort'] ?? null) === 'deadline_desc')>Terjauh dahulu</option>
            </select>
            <x-field-error name="sort" />
        </div>
        <div>
            <label for="deadline_from">Tenggat dari</label>
            <input id="deadline_from" name="deadline_from" type="date" value="{{ $filters['deadline_from'] ?? '' }}">
            <x-field-error name="deadline_from" />
        </div>
        <div>
            <label for="deadline_to">Tenggat sampai</label>
            <input id="deadline_to" name="deadline_to" type="date" value="{{ $filters['deadline_to'] ?? '' }}">
            <x-field-error name="deadline_to" />
        </div>
        <div class="form-actions">
            <button class="button" type="submit">Terapkan filter</button>
            @if ($filters !== [])
                <a href="{{ route('production.index') }}">Kosongkan filter</a>
            @endif
        </div>
    </form>

    <div class="table-scroll">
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
                        <td>{{ $order->latestProductionHistory->status->label() }}</td>
                        <td><a href="{{ route('production.show', $order) }}">Detail produksi</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tidak ada pesanan produksi yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endsection
