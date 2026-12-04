@extends('layouts.app')

@section('title', 'Data Pelanggan')

@section('content')
    <x-page-heading title="Data Pelanggan">
        @can('manage', \App\Models\Customer::class)
            <a class="button" href="{{ route('customers.create') }}"><x-icon name="plus" /> Tambah Pelanggan</a>
        @endcan
    </x-page-heading>

    <form class="account-fields filter-panel sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end" method="GET" action="{{ route('customers.index') }}">
        <div>
            <label for="q">Nama atau nomor telepon</label>
            <input id="q" name="q" @error('q') aria-invalid="true" aria-describedby="error-q" @enderror type="search" value="{{ $search }}" maxlength="255">
            <x-field-error name="q" id="error-q" />
        </div>
        <div>
            <label for="status">Status pelanggan</label>
            <select id="status" name="status" @error('status') aria-invalid="true" aria-describedby="error-status" @enderror>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="archived" @selected($status === 'archived')>Diarsipkan</option>
            </select>
            <x-field-error name="status" id="error-status" />
        </div>
        <button class="button" type="submit">Terapkan filter</button>
    </form>

    <x-field-error name="customer" />

    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pelanggan">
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
                        <td><x-badge :label="$customer->trashed() ? 'Diarsipkan' : 'Aktif'" :tone="$customer->trashed() ? 'slate' : 'green'" /></td>
                        <td>
                            <div class="form-actions">
                                <a href="{{ route('customers.show', $customer) }}">Lihat detail</a>
                                @include('customers.actions')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state>{{ $search !== '' ? 'Tidak ada pelanggan yang cocok.' : ($status === 'archived' ? 'Belum ada pelanggan yang diarsipkan.' : 'Belum ada data pelanggan.') }}</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links('pagination.app') }}
@endsection
