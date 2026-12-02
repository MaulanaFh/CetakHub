@extends('layouts.app')

@section('title', 'Data Pelanggan')

@section('content')
    <div class="account-heading">
        <h1>Data Pelanggan</h1>
        @can('manage', \App\Models\Customer::class)
            <a class="button" href="{{ route('customers.create') }}">Tambah Pelanggan</a>
        @endcan
    </div>

    <form class="account-fields sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end" method="GET" action="{{ route('customers.index') }}">
        <div>
            <label for="q">Nama atau nomor telepon</label>
            <input id="q" name="q" type="search" value="{{ $search }}" maxlength="255">
            <x-field-error name="q" />
        </div>
        <div>
            <label for="status">Status pelanggan</label>
            <select id="status" name="status">
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="archived" @selected($status === 'archived')>Diarsipkan</option>
            </select>
            <x-field-error name="status" />
        </div>
        <button class="button" type="submit">Terapkan filter</button>
    </form>

    <x-field-error name="customer" />

    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Nama</th><th scope="col">Telepon</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td>{{ $customer->name }}</td>
                        <td>{{ $customer->phone }}</td>
                        <td>{{ $customer->email ?? '—' }}</td>
                        <td>{{ $customer->trashed() ? 'Diarsipkan' : 'Aktif' }}</td>
                        <td>
                            <div class="form-actions">
                                <a href="{{ route('customers.show', $customer) }}">Lihat detail</a>
                                @include('customers.actions')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ $search !== '' ? 'Tidak ada pelanggan yang cocok.' : ($status === 'archived' ? 'Belum ada pelanggan yang diarsipkan.' : 'Belum ada data pelanggan.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
@endsection
