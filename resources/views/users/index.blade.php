@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-heading title="Pengguna">
        <a class="button" href="{{ route('users.create') }}"><x-icon name="plus" /> Tambah pengguna</a>
    </x-page-heading>

    <form class="account-fields filter-panel user-filters" method="GET" action="{{ route('users.index') }}">
        <div>
            <label for="q">Nama atau email</label>
            <input id="q" name="q" @error('q') aria-invalid="true" aria-describedby="error-q" @enderror type="search" value="{{ $filters['q'] ?? '' }}" maxlength="255">
            <x-field-error name="q" id="error-q" />
        </div>
        <div>
            <label for="role">Role</label>
            <select id="role" name="role" @error('role') aria-invalid="true" aria-describedby="error-role" @enderror>
                <option value="">Semua role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? null) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="role" id="error-role" />
        </div>
        <div>
            <label for="is_active">Status</label>
            <select id="is_active" name="is_active" @error('is_active') aria-invalid="true" aria-describedby="error-is_active" @enderror>
                <option value="">Semua status</option>
                <option value="1" @selected(($filters['is_active'] ?? null) === '1')>Aktif</option>
                <option value="0" @selected(($filters['is_active'] ?? null) === '0')>Nonaktif</option>
            </select>
            <x-field-error name="is_active" id="error-is_active" />
        </div>
        <button class="button" type="submit">Terapkan filter</button>
    </form>

    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pengguna">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($users as $account)
                    <tr>
                        <td>{{ $account->name }}</td>
                        <td>{{ $account->email }}</td>
                        <td><x-badge :status="$account->assignedRole()" :label="$account->assignedRole()?->label() ?? 'Role tidak valid'" /></td>
                        <td><x-badge :label="$account->is_active ? 'Aktif' : 'Nonaktif'" :tone="$account->is_active ? 'green' : 'slate'" /></td>
                        <td><a href="{{ route('users.show', $account) }}">Lihat detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state>Belum ada pengguna yang cocok.</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links('pagination.app') }}
@endsection
