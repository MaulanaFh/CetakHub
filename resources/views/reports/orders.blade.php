@extends('reports.layout')

@section('title', 'Laporan Pesanan')
@section('report-description', 'Pesanan dikelompokkan menurut tanggal pembuatan. Status yang tercantum adalah status terkini.')

@section('report-filters')
    <div>
        <label for="q">Kode atau judul pesanan</label>
        <input id="q" name="q" type="search" maxlength="255" value="{{ is_string(old('q')) ? old('q') : ($filters['q'] ?? '') }}">
        <x-field-error name="q" />
    </div>
    <div>
        <label for="status">Status pesanan</label>
        <select id="status" name="status">
            <option value="">Semua status</option>
            @foreach (\App\Enums\OrderStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(old('status', $filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <x-field-error name="status" />
    </div>
@endsection

@section('report-results')
    @include('reports.summary', ['metrics' => ['Jumlah pesanan' => $total, 'Aktif' => $active, 'Selesai' => $completed, 'Dibatalkan' => $cancelled]])
    <section class="rounded-lg border border-slate-200 bg-white p-4" aria-labelledby="order-distribution">
        <h2 id="order-distribution" class="mt-0 text-base">Distribusi status terkini</h2>
        <dl class="m-0 flex flex-wrap gap-x-5 gap-y-2">
            @foreach (\App\Enums\OrderStatus::cases() as $status)
                <div class="flex gap-2 text-sm">
                    <dt>{{ $status->label() }}</dt>
                    <dd class="m-0 font-semibold tabular-nums">{{ $summary[$status->value] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
    <div class="table-scroll">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Kode</th><th scope="col">Judul</th><th scope="col">Pelanggan</th><th scope="col">Dibuat</th><th scope="col">Tenggat</th><th scope="col">Jumlah cetak</th><th scope="col">Status terkini</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $order)
                    <tr>
                        <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_code }}</a></td>
                        <td>{{ $order->title }}</td>
                        <td>{{ $order->customer->name }}</td>
                        <td>{{ $order->created_at->format('d/m/Y') }}</td>
                        <td>{{ $order->deadline->format('d/m/Y') }}</td>
                        <td>{{ $order->quantity }}</td>
                        <td>{{ $order->status->label() }}@if ($order->trashed()) <span class="block text-sm">Arsip</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Tidak ada pesanan dalam hasil filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
@endsection
