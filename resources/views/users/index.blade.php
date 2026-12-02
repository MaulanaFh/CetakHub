@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <div class="account-heading">
        <h1>Pengguna</h1>
        <a class="button" href="{{ route('users.create') }}">Tambah pengguna</a>
    </div>

    <form class="account-fields user-filters" method="GET" action="{{ route('users.index') }}">
        <div>
            <label for="q">Nama atau email</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" />
        </div>
        <div>
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="">Semua role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? null) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="role" />
        </div>
        <div>
            <label for="is_active">Status</label>
            <select id="is_active" name="is_active">
                <option value="">Semua status</option>
                <option value="1" @selected(($filters['is_active'] ?? null) === '1')>Aktif</option>
                <option value="0" @selected(($filters['is_active'] ?? null) === '0')>Nonaktif</option>
            </select>
            <x-field-error name="is_active" />
        </div>
        <button class="button" type="submit">Terapkan filter</button>
    </form>

    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($users as $account)
                    <tr>
                        <td>{{ $account->name }}</td>
                        <td>{{ $account->email }}</td>
                        <td>{{ $account->assignedRole()?->label() ?? 'Role tidak valid' }}</td>
                        <td>{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td><a href="{{ route('users.show', $account) }}">Lihat detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada pengguna yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
