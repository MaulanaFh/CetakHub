@extends('reports.layout')

@section('title', 'Laporan Riwayat Produksi')
@section('report-description', 'Periode mengikuti waktu pencatatan aktivitas. Satu pesanan dapat memiliki beberapa aktivitas.')

@section('report-filters')
    <div>
        <label for="q">Kode atau judul pesanan</label>
        <input id="q" name="q" @error('q') aria-invalid="true" aria-describedby="error-q" @enderror type="search" maxlength="255" value="{{ is_string(old('q')) ? old('q') : ($filters['q'] ?? '') }}">
        <x-field-error name="q" id="error-q" />
    </div>
    <div>
        <label for="stage">Tahap produksi</label>
        <select id="stage" name="stage" @error('stage') aria-invalid="true" aria-describedby="error-stage" @enderror>
            <option value="">Semua tahap</option>
            @foreach (\App\Enums\ProductionStatus::cases() as $stage)
                <option value="{{ $stage->value }}" @selected(old('stage', $filters['stage'] ?? '') === $stage->value)>{{ $stage->label() }}</option>
            @endforeach
        </select>
        <x-field-error name="stage" id="error-stage" />
    </div>
@endsection

@section('report-results')
    @include('reports.summary', ['metrics' => ['Jumlah aktivitas' => $activities, 'Pesanan unik' => $uniqueOrders]])
    <section class="account-card" aria-labelledby="stage-counts">
        <h2 id="stage-counts" class="mt-0 text-base">Aktivitas per tahap dalam periode</h2>
        <dl class="m-0 flex flex-wrap gap-x-5 gap-y-2">
            @foreach (\App\Enums\ProductionStatus::cases() as $stage)
                <div class="flex gap-2 text-sm">
                    <dt>{{ $stage->label() }}</dt>
                    <dd class="m-0 font-semibold tabular-nums">{{ $summary[$stage->value] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Hasil laporan produksi">
        <table class="account-table" data-wide>
            <thead>
                <tr><th scope="col">Pesanan</th><th scope="col">Tahap tercatat</th><th scope="col">Pelaku</th><th scope="col">Waktu</th><th scope="col">Catatan</th><th scope="col">Status pesanan terkini</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $entry)
                    <tr>
                        <td><a href="{{ route('orders.show', $entry->order) }}">{{ $entry->order->order_code }}</a><br>{{ $entry->order->title }}</td>
                        <td><x-badge :status="$entry->status" /></td>
                        <td>{{ $entry->user->name }}</td>
                        <td><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('d/m/Y H:i:s') }}</time></td>
                        <td class="whitespace-pre-line break-words">{{ $entry->notes ?? '—' }}</td>
                        <td><x-badge :status="$entry->order->status" /> @if ($entry->order->trashed()) <x-badge label="Arsip" /> @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state>Tidak ada aktivitas produksi dalam hasil filter.</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links('pagination.app') }}
@endsection
