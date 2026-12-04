@extends('layouts.app')

@section('title', 'Detail Produksi')

@section('content')
    @php($design = $order->approvedDesign)

    <x-breadcrumb :href="route('production.index')" label="Produksi" current="Detail produksi" />
    <section class="account-card" aria-labelledby="production-title">
        <h1 id="production-title">{{ $order->title }}</h1>
        <div class="form-actions">
            <x-badge :status="$current->status" />
            @if ($order->trashed())<x-badge label="Pesanan diarsipkan" />@endif
        </div>
        <dl class="account-details">
            <dt>Kode</dt><dd>{{ $order->order_code }}</dd>
            <dt>Tenggat</dt><dd>{{ $order->deadline->format('d/m/Y') }}</dd>
            <dt>Spesifikasi</dt><dd class="whitespace-pre-line break-words">{{ $order->description }}</dd>
            @if ($order->size)<dt>Ukuran</dt><dd>{{ $order->size }}</dd>@endif
            @if ($order->requested_material)<dt>Bahan diminta</dt><dd>{{ $order->requested_material }}</dd>@endif
            @if ($order->finishing)<dt>Finishing pesanan</dt><dd>{{ $order->finishing }}</dd>@endif
            <dt>Jumlah cetak</dt><dd>{{ $order->quantity }}</dd>
            <dt>Desain final</dt>
            <dd class="break-words">
                {{ $design->original_filename }} (versi {{ $design->version }})
                @can('download', $design)
                    <a class="button button-ghost" href="{{ route('orders.designs.download', [$order, $design]) }}"><x-icon name="download" /> Unduh desain final</a>
                @endcan
            </dd>
        </dl>
        <div class="form-actions">
            <a class="button button-ghost" href="{{ route('production.index') }}">Kembali ke antrean</a>
            <a href="{{ route('orders.show', $order) }}">Lihat detail pesanan</a>
        </div>
        <x-field-error name="production" />
        <x-field-error name="history_id" />
        @if ($action !== null)
            <form class="account-fields mt-6" method="POST" action="{{ route($action, $order) }}"
                  data-confirm="Lanjutkan ke tahap berikutnya?">
                @csrf
                <input type="hidden" name="history_id" value="{{ $current->id }}">
                <div>
                    <label for="notes">Catatan tahap berikutnya (opsional)</label>
                    <textarea id="notes" name="notes" @error('notes') aria-invalid="true" aria-describedby="error-notes" @enderror rows="3" maxlength="5000">{{ is_string(old('notes')) ? old('notes') : '' }}</textarea>
                    <x-field-error name="notes" id="error-notes" />
                </div>
                <div><button class="button" type="submit">{{ $next->actionLabel() }}</button></div>
            </form>
        @endif
    </section>

    <div class="detail-columns mt-6">
        <section class="account-card" aria-labelledby="issued-materials">
            <h2 id="issued-materials">Bahan yang dikeluarkan</h2>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Bahan yang dikeluarkan">
                <table class="account-table">
                    <thead><tr><th scope="col">Bahan</th><th scope="col">Jumlah</th></tr></thead>
                    <tbody>
                        @foreach ($order->stockMovements as $movement)
                            <tr>
                                <td>{{ $movement->material->name }}{{ $movement->material->trashed() ? ' (Arsip)' : '' }}</td>
                                <td>{{ $movement->quantity }} {{ $movement->material->unit }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="account-card" aria-labelledby="production-history">
            <h2 id="production-history">Riwayat produksi</h2>
            <ol class="timeline">
                @foreach ($order->productionHistories as $entry)
                    <li @if ($current->id === $entry->id) aria-current="step" @endif>
                        <x-badge :status="$entry->status" />
                        @if ($current->id === $entry->id)<span class="workflow-current">Tahap saat ini</span>@endif
                        <p class="text-sm">{{ $entry->user->name }} · <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('d/m/Y H:i') }}</time></p>
                        @if ($entry->notes)
                            <p class="whitespace-pre-line break-words">{{ $entry->notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
