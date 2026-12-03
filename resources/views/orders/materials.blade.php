<section class="account-card mt-6" aria-labelledby="requirements-title">
    <h2 id="requirements-title">Kebutuhan bahan</h2>
    <x-field-error name="requirements" />
    <x-field-error name="snapshot" />
    <x-field-error name="material_id" />
    <x-field-error name="quantity" />

    @if ($order->status === \App\Enums\OrderStatus::WaitingMaterial && $requirements->isNotEmpty())
        <p role="status">{{ max($shortages) === 0 ? 'Stok saat ini cukup untuk semua kebutuhan.' : 'Stok saat ini belum cukup untuk semua kebutuhan.' }}</p>
        <p class="text-sm">Stok diperiksa kembali saat pengeluaran dikonfirmasi.</p>
    @endif
    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr>
                    <th scope="col">Bahan</th>
                    <th scope="col">Jumlah kebutuhan</th>
                    @if ($order->status === \App\Enums\OrderStatus::WaitingMaterial)
                        <th scope="col">Stok tersedia</th>
                        <th scope="col">Kekurangan</th>
                    @endif
                    @if ($snapshot !== null)<th scope="col">Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($requirements as $row)
                    <tr>
                        <td>{{ $row->material->name }} @if ($row->material->trashed()) (Arsip) @endif</td>
                        <td>{{ $row->quantity }} {{ $row->material->unit }}</td>
                        @if ($order->status === \App\Enums\OrderStatus::WaitingMaterial)
                            <td>{{ $row->material->trashed() ? '0.000' : $row->material->current_stock }}</td>
                            <td>{{ $shortages[$row->id] > 0 ? \App\Support\StockQuantity::decimal($shortages[$row->id]) : 'Cukup' }}</td>
                        @endif
                        @if ($snapshot !== null)
                            <td>
                                <div class="form-actions">
                                    @if (! $row->material->trashed())
                                        <form class="account-fields" method="POST" action="{{ route('orders.materials.update', [$order, $row]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <label for="quantity-{{ $row->id }}" class="sr-only">Jumlah baru {{ $row->material->name }}</label>
                                            <input id="quantity-{{ $row->id }}" name="quantity" inputmode="decimal" value="{{ $row->quantity }}" maxlength="15" required>
                                            <button class="button button-secondary" type="submit">Ubah jumlah</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('orders.materials.destroy', [$order, $row]) }}" onsubmit="return confirm('Hapus kebutuhan bahan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-secondary" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $snapshot !== null ? 5 : ($order->status === \App\Enums\OrderStatus::WaitingMaterial ? 4 : 2) }}">Belum ada kebutuhan bahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($snapshot !== null)
        @if ($choices->isNotEmpty())
            <form class="account-fields mt-4 sm:grid-cols-3 sm:items-end" method="POST" action="{{ route('orders.materials.store', $order) }}">
                @csrf
                <div>
                    <label for="requirement-material">Bahan aktif</label>
                    <select id="requirement-material" name="material_id" required>
                        <option value="">Pilih bahan</option>
                        @foreach ($choices as $choice)
                            <option value="{{ $choice->id }}" @selected(old('material_id') == $choice->id)>{{ $choice->name }} ({{ $choice->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="requirement-quantity">Jumlah kebutuhan</label>
                    <input id="requirement-quantity" name="quantity" inputmode="decimal" maxlength="15" required>
                </div>
                <div><button class="button button-secondary" type="submit">Tambah kebutuhan</button></div>
            </form>
        @else
            <p class="mt-4">Tidak ada bahan aktif lain yang dapat ditambahkan.</p>
        @endif
        @if ($requirements->isNotEmpty())
            <form class="mt-4" method="POST" action="{{ route('orders.materials.confirm', $order) }}" onsubmit="return confirm('Keluarkan seluruh bahan untuk pesanan ini dan lanjutkan ke antrean produksi?')">
                @csrf
                <input type="hidden" name="snapshot" value="{{ $snapshot }}">
                <button class="button" type="submit">Konfirmasi pengeluaran bahan</button>
            </form>
        @endif
    @endif
</section>
