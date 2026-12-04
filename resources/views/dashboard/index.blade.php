
@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')

    <x-page-heading title="Dashboard Operasional" class="dashboard-heading">
        <span class="date-chip">
            <x-icon name="calendar" />
            <time datetime="{{ $today->toDateString() }}">{{ $today->format('d/m/Y') }}</time> WIB
        </span>
        @can('manage', \App\Models\Order::class)
            <a class="button" href="{{ route('orders.create') }}"><x-icon name="plus" /> Tambah Pesanan</a>
        @endcan
    </x-page-heading>

    <h2 class="metric-heading" id="metric-title">Ringkasan operasional</h2>
    <dl class="stats-grid" aria-labelledby="metric-title">
        @foreach ($cards as $key => $card)
            @php
                $icon = match ($key) {
                    'due_soon' => 'calendar',
                    'overdue', 'revision_needed' => 'warning',
                    'low_stock', 'empty_stock' => 'box',
                    'waiting_approval' => 'clock',
                    'completed' => 'check',
                    default => 'orders',
                };
            @endphp
            <x-stat-card :label="$card['label']" :value="$card['total']" :tone="$card['tone']" :icon="$icon" />
        @endforeach
    </dl>

    <div class="dashboard-columns">
        <div class="dashboard-stack">
            @include('dashboard.priority-orders')

            @if ($stock !== null)
                @include('dashboard.stock-alerts')
            @endif

            @if ($activity !== null)
                <section class="account-card" aria-labelledby="activity-title">
                    <h2 id="activity-title">Aktivitas terbaru</h2>
                    @if ($activity->isEmpty())
                        <x-empty-state>Belum ada aktivitas.</x-empty-state>
                    @else
                        <ul class="m-0 list-none divide-y divide-slate-200 p-0">
                            @foreach ($activity as $event)
                                <li class="flex flex-wrap justify-between gap-2 py-2">
                                    <div class="min-w-0 break-words">
                                        <span class="block text-sm text-slate-600">{{ $event['label'] }}</span>
                                        <a href="{{ $event['url'] }}">{{ $event['detail'] }}</a>
                                    </div>
                                    <time class="text-sm text-slate-600" datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->format('d/m/Y H:i') }}</time>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>

        @if ($distribution !== null || $production !== null || $movements !== null)
        <div class="dashboard-stack">
            @if ($distribution !== null)
                <section class="account-card" aria-labelledby="order-status-title">
                    <h2 id="order-status-title" class="mt-0">Distribusi status pesanan</h2>
                    <p class="text-sm text-slate-600">Semua periode, termasuk pesanan selesai dan batal yang diarsipkan.</p>
                    @if ($distributionTotal === 0)
                        <x-empty-state>Belum ada pesanan.</x-empty-state>
                    @else
                        <ul class="m-0 list-none space-y-3 p-0">
                            @foreach (\App\Enums\OrderStatus::cases() as $status)
                                <li>
                                    <div class="flex items-center justify-between gap-3 text-sm">
                                        <x-badge :status="$status" />
                                        <span class="font-semibold tabular-nums">{{ $distribution[$status->value] }}</span>
                                    </div>
                                    <progress
                                        class="h-2 w-full accent-indigo-600"
                                        aria-label="{{ $status->label() }}"
                                        max="{{ $distributionTotal }}"
                                        value="{{ $distribution[$status->value] }}"
                                    ></progress>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($production !== null)
                <section class="account-card" aria-labelledby="production-title">
                    <div class="section-heading">
                        <h2 id="production-title">Ringkasan produksi</h2>
                        <a href="{{ route('production.index') }}">Buka produksi</a>
                    </div>
                    <p class="text-sm text-slate-600">Tahap terkini pesanan yang tampil di modul Produksi.</p>
                    <dl class="m-0 grid grid-cols-2 gap-3">
                        @foreach (\App\Enums\ProductionStatus::cases() as $stage)
                            <div class="rounded-md bg-slate-50 px-3 py-2">
                                <dt class="text-sm"><a href="{{ route('production.index', ['stage' => $stage->value]) }}"><x-badge :status="$stage" /></a></dt>
                                <dd @class(['m-0 mt-1 text-xl font-semibold tabular-nums', 'text-emerald-800' => $stage === \App\Enums\ProductionStatus::Completed])>
                                    {{ $production[$stage->value] }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($movements !== null)
                <section class="account-card" aria-labelledby="movement-title">
                    <div class="section-heading">
                        <h2 id="movement-title">Pergerakan stok terbaru</h2>
                        <a href="{{ route('stock-movements.index') }}">Buka jurnal stok</a>
                    </div>
                    <ul class="m-0 list-none divide-y divide-slate-200 p-0">
                        @forelse ($movements as $movement)
                            <li class="flex flex-wrap justify-between gap-2 py-2">
                                <div>
                                    <a href="{{ route('stock-movements.index', ['material_id' => $movement->material_id]) }}">{{ $movement->material->name }}</a>
                                    <span class="block text-sm">{{ $movement->type->label() }} · {{ $movement->quantity }} {{ $movement->material->unit }}</span>
                                </div>
                                <time class="text-sm text-slate-600" datetime="{{ $movement->created_at->toIso8601String() }}">{{ $movement->created_at->format('d/m/Y H:i') }}</time>
                            </li>
                        @empty
                            <li><x-empty-state>Belum ada pergerakan stok.</x-empty-state></li>
                        @endforelse
                    </ul>
                </section>
            @endif

        </div>
        @endif
    </div>

@endsection
