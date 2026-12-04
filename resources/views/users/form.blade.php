@extends('layouts.app')

@php
    $editing = $account->exists;
    $ownAccount = $account->is(auth()->user());
    $title = $editing ? 'Edit pengguna' : 'Tambah pengguna';
@endphp

@section('title', $title)

@section('content')
    <x-breadcrumb :href="route('users.index')" label="Pengguna" :current="$title" />
    <section class="account-card form-card" aria-labelledby="account-title">
        <h1 id="account-title">{{ $title }}</h1>

        <form class="account-fields" method="POST" action="{{ $editing ? route('users.update', $account) : route('users.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div>
                <label for="name">Nama</label>
                <input id="name" name="name" @error('name') aria-invalid="true" aria-describedby="error-name" @enderror type="text" value="{{ is_string(old('name')) ? old('name') : $account->name }}" maxlength="255" required>
                <x-field-error name="name" id="error-name" />
            </div>

            <div>
                <label for="email">Email</label>
                <input id="email" name="email" @error('email') aria-invalid="true" aria-describedby="error-email" @enderror type="email" value="{{ is_string(old('email')) ? old('email') : $account->email }}" maxlength="255" required>
                <x-field-error name="email" id="error-email" />
            </div>

            @if (! $ownAccount)
                <div>
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="">Pilih role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $account->role) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="role" />
                </div>

                @unless ($editing)
                    <div>
                        <label for="is_active">Status akun</label>
                        <select id="is_active" name="is_active" required>
                            @php($active = old('is_active', '1'))
                            <option value="1" @selected($active === '1')>Aktif</option>
                            <option value="0" @selected($active === '0')>Nonaktif</option>
                        </select>
                        <x-field-error name="is_active" />
                    </div>
                @endunless

                <div>
                    <label for="password">Kata sandi {{ $editing ? '(opsional)' : '' }}</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" @required(! $editing)>
                    <x-field-error name="password" />
                </div>

                <div>
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $editing)>
                </div>
            @else
                <p>Role <strong>{{ $account->assignedRole()?->label() }}</strong></p>
                <x-field-error name="role" />
                <x-field-error name="is_active" />
                <x-field-error name="password" />
            @endif

            <div class="form-actions">
                <button class="button" type="submit">Simpan pengguna</button>
                <a class="button button-ghost" href="{{ $editing ? route('users.show', $account) : route('users.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
