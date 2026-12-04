<nav class="sidebar-nav" aria-label="Menu utama">
    <div class="nav-group">
        <x-nav-link route="dashboard" icon="dashboard">Dashboard</x-nav-link>
    </div>

    <div class="nav-group">
        <p class="nav-label">Operasional</p>
        @can('viewAny', \App\Models\Order::class)
            <x-nav-link route="orders.index" match="orders.*" icon="orders">Pesanan</x-nav-link>
        @endcan
        @can('viewAny', \App\Models\Customer::class)
            <x-nav-link route="customers.index" match="customers.*" icon="users">Pelanggan</x-nav-link>
        @endcan
        @can('viewAny', \App\Models\Material::class)
            <x-nav-link route="materials.index" match="materials.*" icon="box">Persediaan</x-nav-link>
        @endcan
        @can('viewAny', \App\Models\StockMovement::class)
            <x-nav-link route="stock-movements.index" match="stock-movements.*" icon="stock">Pergerakan Stok</x-nav-link>
        @endcan
        @can('viewAny', \App\Models\ProductionHistory::class)
            <x-nav-link route="production.index" match="production.*" icon="print">Produksi</x-nav-link>
        @endcan
    </div>

    @canany(['view-order-report', 'view-stock-report', 'view-production-report'])
        <div class="nav-group">
            <p class="nav-label">Pemantauan</p>
            @can('view-order-report')
                <x-nav-link route="reports.orders" match="reports.*" icon="report">Laporan</x-nav-link>
            @elsecan('view-stock-report')
                <x-nav-link route="reports.stock" match="reports.*" icon="report">Laporan</x-nav-link>
            @elsecan('view-production-report')
                <x-nav-link route="reports.production" match="reports.*" icon="report">Laporan</x-nav-link>
            @endcan
        </div>
    @endcanany

    <div class="nav-group">
        <p class="nav-label">Pengaturan</p>
        @can('viewAny', \App\Models\User::class)
            <x-nav-link route="users.index" match="users.*" icon="account">Pengguna</x-nav-link>
        @endcan
        <x-nav-link route="password.edit" match="password.*" icon="lock">Ganti kata sandi</x-nav-link>
    </div>
</nav>
