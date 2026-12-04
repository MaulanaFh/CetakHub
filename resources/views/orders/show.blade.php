@extends('layouts.app')

@section('title', 'Detail Pesanan')

@section('content')
    @php
        $role = auth()->user()->assignedRole();
        $canReadOperation = in_array($role, [\App\Enums\Role::Owner, \App\Enums\Role::Admin], true);
    @endphp
    <x-breadcrumb :href="route('orders.index')" label="Pesanan" current="Detail pesanan" />
    <section class="account-card" aria-labelledby="order-title">
        <h1 id="order-title">{{ $order->title }}</h1>
        @include('orders.status')
        @include('orders.workflow')
        <dl class="account-details">
            <dt>Kode</dt><dd>{{ $order->order_code }}</dd>
            <dt>Pelanggan</dt>
            <dd>
                @if ($canReadOperation)
                    <a href="{{ route('customers.show', $order->customer) }}">{{ $order->customer->name }}</a>
                    @if ($order->customer->trashed()) (Diarsipkan) @endif
                @else
                    {{ $order->customer->name }}
                @endif
            </dd>
            <dt>Tenggat</dt><dd>{{ $order->deadline->format('d/m/Y') }}</dd>
            @if ($productionStage !== null)
                <dt>Tahap produksi</dt>
                <dd>
                    <x-badge :status="$productionStage" />
                    @can('view', [\App\Models\ProductionHistory::class, $order])
                        <a href="{{ route('production.show', $order) }}">Lihat riwayat produksi</a>
                    @endcan
                </dd>
            @endif
            <dt>Bahan diminta</dt><dd>{{ $order->requested_material ?? '—' }}</dd>
            @if ($role !== \App\Enums\Role::Inventory)
                <dt>Spesifikasi</dt><dd class="whitespace-pre-line">{{ $order->description }}</dd>
                <dt>Ukuran</dt><dd>{{ $order->size ?? '—' }}</dd>
                <dt>Finishing</dt><dd>{{ $order->finishing ?? '—' }}</dd>
                <dt>Jumlah</dt><dd>{{ $order->quantity }}</dd>
            @endif
            @if ($canReadOperation)
                <dt>Catatan</dt><dd class="whitespace-pre-line">{{ $order->notes ?? '—' }}</dd>
                <dt>Pencatat</dt><dd>{{ $order->creator->name }}</dd>
                @if ($order->cancelled_at)
                    <dt>Pembatalan</dt><dd>{{ $order->cancelled_at->format('d/m/Y H:i') }} oleh {{ $order->canceller?->name ?? '—' }}</dd>
                    <dt>Alasan</dt><dd class="whitespace-pre-line">{{ $order->cancellation_reason }}</dd>
                @endif
            @endif
        </dl>
        <x-field-error name="order" />
        <div class="form-actions">
            @can('manage', \App\Models\Order::class)
                @if ($order->trashed())
                    <form method="POST" action="{{ route('orders.restore', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button button-secondary" type="submit">Pulihkan</button>
                    </form>
                @elseif ($order->status->isTerminal())
                    <form method="POST" action="{{ route('orders.archive', $order) }}" data-confirm="Arsipkan pesanan ini?">
                        @csrf
                        @method('PATCH')
                        <button class="button button-danger" type="submit">Arsipkan</button>
                    </form>
                @else
                    <a class="button" href="{{ route('orders.edit', $order) }}">Edit Pesanan</a>
                @endif
            @endcan
            @if (! $order->trashed() && $order->status === \App\Enums\OrderStatus::Pending && $role === \App\Enums\Role::Designer)
                <form method="POST" action="{{ route('orders.start-design', $order) }}">
                    @csrf
                    @method('PATCH')
                    <button class="button" type="submit">Mulai Desain</button>
                </form>
            @endif
            <a class="button button-ghost" href="{{ route('orders.index', ['archive' => $order->trashed() ? 'archived' : 'current']) }}">Kembali ke daftar</a>
        </div>
        @if ($role === \App\Enums\Role::Admin && ! $order->trashed() && $order->status->allowsCancellation())
            <form class="account-fields mt-6" method="POST" action="{{ route('orders.cancel', $order) }}" data-confirm="Batalkan pesanan ini?">
                @csrf
                @method('PATCH')
                <h2 class="m-0">Pembatalan pesanan</h2>
                <div>
                    <label for="cancellation_reason">Alasan pembatalan</label>
                    <textarea id="cancellation_reason" name="cancellation_reason" @error('cancellation_reason') aria-invalid="true" aria-describedby="error-cancellation_reason" @enderror rows="3" maxlength="5000" required>{{ is_scalar(old('cancellation_reason')) ? old('cancellation_reason') : '' }}</textarea>
                    <x-field-error name="cancellation_reason" id="error-cancellation_reason" />
                </div>
                <div><button class="button button-danger" type="submit">Batalkan Pesanan</button></div>
            </form>
        @endif
    </section>
    @include('orders.designs')
    @if ($requirements !== null)
        @include('orders.materials')
    @endif
@endsection
