@extends('layouts.app')

@section('title', 'Masuk')
@section('main-class', 'auth-screen')

@section('content')
    <section class="account-card" aria-labelledby="login-title">
        <h1 id="login-title">Masuk ke CetakHub</h1>
        <form class="account-fields" method="POST" action="{{ route('login.store') }}">
            @csrf

            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="username" required autofocus>
                <x-field-error name="email" />
            </div>

            <div>
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <x-field-error name="password" />
            </div>

            <button class="button" type="submit">Masuk</button>
        </form>
    </section>
@endsection
