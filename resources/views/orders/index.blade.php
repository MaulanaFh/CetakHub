@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
    <div class="account-heading">
        <h1>Pesanan</h1>
        @can('manage', \App\Models\Order::class)
            <a class="button" href="{{ route('orders.create') }}">Tambah Pesanan</a>
        @endcan
    </div>

    <form class="account-fields sm:grid-cols-2 lg:grid-cols-3" method="GET" action="{{ route('orders.index') }}">
        <div>
            <label for="q">Kode, pelanggan, atau judul</label>
            <input id="q" name="q" type="search" maxlength="255" value="{{ $filters['q'] ?? '' }}">
            <x-field-error name="q" />
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="status" />
        </div>
        <div>
            <label for="archive">Tampilan</label>
            <select id="archive" name="archive">
                <option value="current" @selected(($filters['archive'] ?? '') === 'current')>Daftar kerja</option>
                <option value="archived" @selected(($filters['archive'] ?? '') === 'archived')>Diarsipkan</option>
            </select>
            <x-field-error name="archive" />
        </div>
        @foreach (['deadline_from' => 'Tenggat mulai', 'deadline_to' => 'Tenggat sampai'] as $field => $label)
            <div>
                <label for="{{ $field }}">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="date" value="{{ $filters[$field] ?? '' }}">
                <x-field-error :name="$field" />
            </div>
        @endforeach
        <div class="self-end">
            <button class="button" type="submit">Terapkan filter</button>
        </div>
    </form>

    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Kode</th><th scope="col">Judul</th><th scope="col">Pelanggan</th><th scope="col">Tenggat</th><th scope="col">Status</th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_code }}</a></td>
                        <td>{{ $order->title }}</td>
                        <td>{{ $order->customer->name }}</td>
                        <td>{{ $order->deadline->format('d/m/Y') }}</td>
                        <td>@include('orders.status')</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tidak ada pesanan dalam daftar ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endsection
