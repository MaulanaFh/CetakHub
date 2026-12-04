@extends('layouts.base')

@section('body')
    <main class="guest-screen">
        <div class="guest-panel">
            <x-brand />
            <section class="account-card" aria-labelledby="error-title">
                <span class="error-code">HTTP @yield('code')</span>
                <h1 id="error-title">@yield('title')</h1>
                <p>@yield('message')</p>
                <a class="button" href="{{ route('home') }}">Kembali ke beranda</a>
            </section>
        </div>
    </main>
@endsection
