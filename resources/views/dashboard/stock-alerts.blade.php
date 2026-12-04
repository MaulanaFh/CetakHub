<section class="account-card" aria-labelledby="stock-alerts-title">
    <div class="section-heading">
        <h2 id="stock-alerts-title">Peringatan stok</h2>
        <a href="{{ route('materials.index', ['stock' => \App\Enums\StockCondition::Low->value]) }}">Lihat stok rendah</a>
    </div>
    <p class="text-sm text-slate-600">Bahan aktif dengan saldo sama dengan atau di bawah batas minimum.</p>
    <div class="form-actions">
        <x-badge :label="$stock['count'].' stok rendah (termasuk habis)'" tone="amber" />
        <x-badge :label="$stock['empty'].' stok habis'" tone="red" />
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Bahan dengan stok rendah">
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
                    <tr><td colspan="4"><x-empty-state>Tidak ada bahan dengan stok rendah.</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
