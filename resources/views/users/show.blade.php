@extends('layouts.app')

@section('title', 'Detail pengguna')

@section('content')
    <section class="account-card" aria-labelledby="account-title">
        <h1 id="account-title">{{ $account->name }}</h1>
        <dl class="account-details">
            <dt>Email</dt><dd>{{ $account->email }}</dd>
            <dt>Role</dt><dd>{{ $account->assignedRole()?->label() ?? 'Role tidak valid' }}</dd>
            <dt>Status</dt><dd>{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
        </dl>

        <x-field-error name="is_active" />
        <div class="form-actions">
            <a class="button" href="{{ route('users.edit', $account) }}">Edit pengguna</a>
            @if (! $account->is(auth()->user()))
                <form method="POST" action="{{ route('users.status', $account) }}"
                    @if ($account->is_active) onsubmit="return confirm('Nonaktifkan akun ini?')" @endif>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}">
                    <button class="button button-secondary" type="submit">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            @endif
            <a href="{{ route('users.index') }}">Kembali</a>
        </div>
    </section>
@endsection
