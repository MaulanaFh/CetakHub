@extends('reports.layout')

@section('title', 'Laporan Pergerakan Persediaan')
@section('report-description', 'Periode mengikuti waktu transaksi. Saldo sebelum dan sesudah adalah saldo historis pada transaksi tersebut.')

@section('report-filters')
    <div>
        <label for="material_id">Bahan</label>
        <select id="material_id" name="material_id" @error('material_id') aria-invalid="true" aria-describedby="error-material_id" @enderror>
            <option value="">Semua bahan</option>
            @foreach ($materials as $material)
                <option value="{{ $material->id }}" @selected(old('material_id', $filters['material_id'] ?? null) == $material->id)>
                    {{ $material->name }}{{ $material->trashed() ? ' (Arsip)' : '' }}
                </option>
            @endforeach
        </select>
        <x-field-error name="material_id" id="error-material_id" />
    </div>
    <div>
        <label for="type">Jenis pergerakan</label>
        <select id="type" name="type" @error('type') aria-invalid="true" aria-describedby="error-type" @enderror>
            <option value="">Masuk dan keluar</option>
            @foreach (\App\Enums\StockMovementType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <x-field-error name="type" id="error-type" />
    </div>
    <div>
        <label for="movement_id">Nomor transaksi</label>
        <input id="movement_id" name="movement_id" @error('movement_id') aria-invalid="true" aria-describedby="error-movement_id" @enderror type="number" min="1" value="{{ is_scalar(old('movement_id')) ? old('movement_id') : ($filters['movement_id'] ?? '') }}">
        <x-field-error name="movement_id" id="error-movement_id" />
    </div>
@endsection

@section('report-results')
    @include('reports.summary', ['metrics' => [
        'Jumlah transaksi' => $rows->total(),
        'Transaksi masuk' => $counts['in'],
        'Transaksi keluar' => $counts['out'],
    ]])

    <section aria-labelledby="material-totals-title">
        <h2 id="material-totals-title">Kuantitas per bahan</h2>
        <p class="text-sm text-slate-600">Total masuk dan keluar mencakup koreksi sesuai arah pergerakannya.</p>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Total per bahan">
            <table class="account-table">
                <thead><tr><th scope="col">Bahan</th><th scope="col">Satuan</th><th scope="col">Masuk</th><th scope="col">Keluar</th></tr></thead>
                <tbody>
                    @forelse ($materialTotals as $material)
                        <tr>
                            <td><a href="{{ route('materials.show', $material->id) }}">{{ $material->name }}</a>@if ($material->deleted_at) (Arsip) @endif</td>
                            <td>{{ $material->unit }}</td>
                            <td>{{ $material->in_total }}</td>
                            <td>{{ $material->out_total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state>Tidak ada kuantitas untuk hasil filter ini.</x-empty-state></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $materialTotals->links('pagination.app', ['label' => 'Halaman ringkasan bahan']) }}
    </section>
    <section aria-labelledby="stock-transactions-title">
        <h2 id="stock-transactions-title">Rincian transaksi</h2>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Rincian transaksi stok">
            <table class="account-table" data-wide>
                <thead>
                    <tr><th scope="col">Nomor dan waktu</th><th scope="col">Bahan</th><th scope="col">Jenis</th><th scope="col">Kuantitas</th><th scope="col">Saldo sebelum</th><th scope="col">Saldo sesudah</th><th scope="col">Pelaku dan alasan</th><th scope="col">Referensi</th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $movement)
                        <tr>
                            <td>#{{ $movement->id }}<br><time datetime="{{ $movement->created_at->toIso8601String() }}">{{ $movement->created_at->format('d/m/Y H:i:s') }}</time></td>
                            <td><a href="{{ route('materials.show', $movement->material) }}">{{ $movement->material->name }}</a>@if ($movement->material->trashed()) (Arsip) @endif</td>
                            <td><x-badge :status="$movement->type" /></td>
                            <td>{{ $movement->quantity }} {{ $movement->material->unit }}</td>
                            <td>{{ $movement->stock_before }}</td>
                            <td>{{ $movement->stock_after }}</td>
                            <td>{{ $movement->user->name }}<br><span class="whitespace-pre-line break-words">{{ $movement->order_id === null || $movement->order ? $movement->notes : '—' }}</span></td>
                            <td>
                                @if ($movement->order)
                                    <a href="{{ route('orders.show', $movement->order) }}">{{ $movement->order->order_code }}</a>
                                @elseif ($movement->order_id === null && ! $movement->original)
                                    Manual
                                @endif
                                @if ($movement->original)
                                    <a class="block" href="{{ route('reports.stock', [
                                        'movement_id' => $movement->original->id,
                                        'from' => $movement->original->created_at->toDateString(),
                                        'to' => $movement->original->created_at->toDateString(),
                                    ]) }}">Koreksi #{{ $movement->original->id }}</a>
                                @elseif ($movement->order_id && ! $movement->order)
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state>Tidak ada transaksi stok dalam hasil filter.</x-empty-state></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links('pagination.app', ['label' => 'Halaman transaksi stok']) }}
    </section>
@endsection
