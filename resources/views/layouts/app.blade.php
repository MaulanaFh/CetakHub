@extends('layouts.base')

@section('body')
    <a class="skip-link" href="#main-content">Langsung ke konten</a>
    @auth('web')
        @php($viewer = auth('web')->user())
        <div class="app-shell">
            <aside class="sidebar" id="app-sidebar" aria-label="Menu utama" data-sidebar>
                <div class="sidebar-brand">
                    <x-brand :href="route('dashboard')" />
                    <button class="icon-button sidebar-close" type="button" aria-label="Tutup navigasi" data-menu-close>
                        <x-icon name="close" />
                    </button>
                </div>
                @include('layouts.navigation')
            </aside>
            <div class="drawer-backdrop" data-menu-backdrop></div>

            <div class="workspace" data-workspace>
                <header class="topbar">
                    <div class="topbar-page">
                        <button class="icon-button menu-toggle" type="button" aria-label="Buka navigasi"
                            aria-expanded="false" aria-controls="app-sidebar" data-menu-toggle>
                            <x-icon name="menu" />
                        </button>
                        <span>@yield('title')</span>
                    </div>
                    <div class="account-nav">
                        <span class="account-icon" aria-hidden="true"><x-icon name="users" /></span>
                        <div class="account-identity">
                            <strong>{{ $viewer->name }}</strong>
                            <x-badge :status="$viewer->assignedRole()" />
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="button button-ghost logout-button" type="submit">
                                <x-icon name="logout" /> Keluar
                            </button>
                        </form>
                    </div>
                </header>
                <main class="content" id="main-content" tabindex="-1">
                    @include('layouts.feedback')
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <main class="guest-screen" id="main-content" tabindex="-1">
            <div class="guest-panel">
                <x-brand />
                @include('layouts.feedback')
                @yield('content')
            </div>
        </main>
    @endauth
@endsection
