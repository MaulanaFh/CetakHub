
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') - CetakHub</title>

    @if (Vite::isRunningHot() || is_file(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .navbar {
            background: #1e293b;
            color: white;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .app-shell {
            display: flex;
            min-height: calc(100vh - 58px);
        }

        .sidebar {
            width: 230px;
            background: #334155;
            padding: 20px;
            color: white;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 5px;
        }

        .sidebar a:hover {
            background: #475569;
        }

        .content {
            flex: 1;
            padding: 30px;
            min-width: 0;
        }

        @media (max-width: 720px) {
            .app-shell {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                padding: 8px 12px;
            }

            .content {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

    <header class="navbar">
        <strong>CetakHub</strong>
        @auth('web')
            <div class="account-nav">
                <span>{{ auth('web')->user()->name }} <small>{{ auth('web')->user()->assignedRole()?->label() }}</small></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-outline" type="submit">Keluar</button>
                </form>
            </div>
        @endauth
    </header>

    <div class="app-shell">
        @auth('web')
            <nav class="sidebar" aria-label="Menu utama">
                <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                @can('viewAny', \App\Models\Customer::class)
                    <a href="{{ route('customers.index') }}" @if (request()->routeIs('customers.*')) aria-current="page" @endif>Pelanggan</a>
                @endcan
                @can('viewAny', \App\Models\Order::class)
                    <a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif>Pesanan</a>
                @endcan
                @can('viewAny', \App\Models\ProductionHistory::class)
                    <a href="{{ route('production.index') }}" @if (request()->routeIs('production.*')) aria-current="page" @endif>Produksi</a>
                @endcan
                @can('viewAny', \App\Models\Material::class)
                    <a href="{{ route('materials.index') }}" @if (request()->routeIs('materials.*')) aria-current="page" @endif>Persediaan</a>
                @endcan
                @can('viewAny', \App\Models\StockMovement::class)
                    <a href="{{ route('stock-movements.index') }}" @if (request()->routeIs('stock-movements.*')) aria-current="page" @endif>Pergerakan Stok</a>
                @endcan
                @can('view-order-report')
                    <a href="{{ route('reports.orders') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>Laporan</a>
                @elsecan('view-stock-report')
                    <a href="{{ route('reports.stock') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>Laporan</a>
                @elsecan('view-production-report')
                    <a href="{{ route('reports.production') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>Laporan</a>
                @endcan
                @can('viewAny', \App\Models\User::class)
                    <a href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>Pengguna</a>
                @endcan
                <a href="{{ route('password.edit') }}" @if (request()->routeIs('password.*')) aria-current="page" @endif>Ganti kata sandi</a>
            </nav>
        @endauth

        <main class="content @yield('main-class')">
            @if (session('success'))
                <p class="flash-success" role="status">{{ session('success') }}</p>
            @endif
            @yield('content')
        </main>

    </div>

</body>
</html>
