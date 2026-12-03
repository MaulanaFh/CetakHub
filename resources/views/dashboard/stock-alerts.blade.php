<section class="account-card" aria-labelledby="stock-alerts-title">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="stock-alerts-title" class="mt-0">Peringatan stok</h2>
        <a href="{{ route('materials.index', ['stock' => \App\Enums\StockCondition::Low->value]) }}">Lihat stok rendah</a>
    </div>
    <p class="text-sm text-slate-600">Bahan aktif dengan saldo sama dengan atau di bawah batas minimum.</p>
    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Bahan</th><th scope="col">Saldo</th><th scope="col">Minimum</th><th scope="col">Kondisi</th></tr>
            </thead>
            <tbody>
                @forelse ($stock['materials'] as $material)
                    <tr>
                        <td><a href="{{ route('materials.show', $material) }}">{{ $material->name }}</a></td>
                        <td>{{ $material->current_stock }} {{ $material->unit }}</td>
                        <td>{{ $material->minimum_stock }} {{ $material->unit }}</td>
                        <td>@include('materials.stock-condition')</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Tidak ada bahan dengan stok rendah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
