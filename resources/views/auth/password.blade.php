@extends('layouts.app')

@section('title', 'Ganti kata sandi')

@section('content')
    <section class="account-card form-card" aria-labelledby="password-title">
        <h1 id="password-title">Ganti kata sandi</h1>
        <p class="form-hint">Gunakan minimal 8 karakter untuk kata sandi baru.</p>
        <form class="account-fields" method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password">Kata sandi saat ini</label>
                <input id="current_password" name="current_password" @error('current_password') aria-invalid="true" aria-describedby="error-current_password" @enderror type="password" autocomplete="current-password" required>
                <x-field-error name="current_password" id="error-current_password" />
            </div>

            <div>
                <label for="password">Kata sandi baru</label>
                <input id="password" name="password" @error('password') aria-invalid="true" aria-describedby="error-password" @enderror type="password" autocomplete="new-password" minlength="8" required>
                <x-field-error name="password" id="error-password" />
            </div>

            <div>
                <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Simpan kata sandi</button>
                <a class="button button-ghost" href="{{ route('dashboard') }}">Kembali</a>
            </div>
        </form>
    </section>
@endsection
