@extends('layouts.app')

@section('title', 'Detail pengguna')

@section('content')
    <x-breadcrumb :href="route('users.index')" label="Pengguna" current="Detail pengguna" />
    <section class="account-card" aria-labelledby="account-title">
        <h1 id="account-title">{{ $account->name }}</h1>
        <dl class="account-details">
            <dt>Email</dt><dd>{{ $account->email }}</dd>
            <dt>Role</dt><dd><x-badge :status="$account->assignedRole()" :label="$account->assignedRole()?->label() ?? 'Role tidak valid'" /></dd>
            <dt>Status</dt><dd><x-badge :label="$account->is_active ? 'Aktif' : 'Nonaktif'" :tone="$account->is_active ? 'green' : 'slate'" /></dd>
        </dl>

        <x-field-error name="is_active" />
        <div class="form-actions">
            <a class="button" href="{{ route('users.edit', $account) }}">Edit pengguna</a>
            @if (! $account->is(auth()->user()))
                <form method="POST" action="{{ route('users.status', $account) }}"
                    @if ($account->is_active) data-confirm="Nonaktifkan akun ini?" @endif>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}">
                    <button @class(['button', 'button-danger' => $account->is_active, 'button-secondary' => ! $account->is_active]) type="submit">
                        {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>
            @else
                <span class="form-hint">Status dan role akun sendiri tidak dapat diubah.</span>
            @endif
            <a class="button button-ghost" href="{{ route('users.index') }}">Kembali</a>
        </div>
    </section>
@endsection
