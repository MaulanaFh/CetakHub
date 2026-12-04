@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="account-card" aria-labelledby="login-title">
        <h1 id="login-title">Masuk ke CetakHub</h1>
        <p>Kelola pesanan, persediaan, dan pekerjaan cetak sesuai peran Anda.</p>
        <form class="account-fields" method="POST" action="{{ route('login.store') }}">
            @csrf

            <div>
                <label for="email">Email</label>
                <input id="email" name="email" @error('email') aria-invalid="true" aria-describedby="error-email" @enderror type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="username" required autofocus>
                <x-field-error name="email" id="error-email" />
            </div>

            <div>
                <label for="password">Kata sandi</label>
                <input id="password" name="password" @error('password') aria-invalid="true" aria-describedby="error-password" @enderror type="password" autocomplete="current-password" required>
                <x-field-error name="password" id="error-password" />
            </div>

            <button class="button" type="submit">Masuk</button>
        </form>
    </section>
@endsection
