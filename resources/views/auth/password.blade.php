@extends('layouts.app')

@section('title', 'Ganti kata sandi')

@section('content')
    <section class="account-card" aria-labelledby="password-title">
        <h1 id="password-title">Ganti kata sandi</h1>
        <form class="account-fields" method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password">Kata sandi saat ini</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <x-field-error name="current_password" />
            </div>

            <div>
                <label for="password">Kata sandi baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                <x-field-error name="password" />
            </div>

            <div>
                <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>

            <button class="button" type="submit">Simpan kata sandi</button>
        </form>
    </section>
@endsection
