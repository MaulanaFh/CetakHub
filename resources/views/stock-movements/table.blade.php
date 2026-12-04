@php($canManageMovement = auth()->user()->can('manage', \App\Models\StockMovement::class))
<div class="table-scroll" tabindex="0" role="region" aria-label="Jurnal pergerakan stok">
    <table class="account-table" data-wide>
        <thead>
            <tr>
                <th scope="col">Nomor / waktu</th>
                @if ($showMaterial)<th scope="col">Bahan</th>@endif
                <th scope="col">Jenis</th><th scope="col">Jumlah</th>
                <th scope="col">Saldo awal</th><th scope="col">Saldo akhir</th>
                <th scope="col">Pesanan</th><th scope="col">Pelaksana / alasan</th>
                @if ($canManageMovement)<th scope="col">Aksi</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td>#{{ $movement->id }}<br>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                    @if ($showMaterial)
                        <td>
                            @can('view', $movement->material)
                                <a href="{{ route('materials.show', $movement->material) }}">{{ $movement->material->name }}</a>
                            @else
                                {{ $movement->material->name }}
                            @endcan
                            @if ($movement->material->trashed()) (Arsip) @endif
                        </td>
                    @endif
                    <td>
                        <x-badge :status="$movement->type" />
                        @if ($movement->reverses_id)<br>Koreksi #{{ $movement->reverses_id }}@endif
                        @if ($movement->reversal_exists)<br>Sudah dikoreksi @endif
                    </td>
                    <td>{{ $movement->quantity }} {{ $movement->material->unit }}</td>
                    <td>{{ $movement->stock_before }}</td><td>{{ $movement->stock_after }}</td>
                    <td>
                        @if ($movement->order)
                            <a href="{{ route('orders.show', $movement->order) }}">{{ $movement->order->order_code }}</a>
                        @else
                            Manual
                        @endif
                    </td>
                    <td>{{ $movement->user->name }}<br><span class="whitespace-pre-line break-words">{{ $movement->notes }}</span></td>
                    @if ($canManageMovement)
                        <td>
                            @if ($movement->canBeReversed() && ! $movement->reversal_exists && ! $movement->material->trashed())
                                <a href="{{ route('stock-movements.correction', $movement) }}">Koreksi</a>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ 7 + (int) $showMaterial + (int) $canManageMovement }}"><x-empty-state>Belum ada pergerakan stok yang sesuai.</x-empty-state></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
