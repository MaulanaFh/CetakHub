
@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')

    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="mt-0 mb-1">Dashboard Operasional</h1>
            <p class="m-0 text-sm text-slate-600">{{ $actor->name }} · {{ $actor->assignedRole()->label() }}</p>
        </div>
        <p class="m-0 text-sm text-slate-600"><time datetime="{{ $today->toDateString() }}">{{ $today->format('d/m/Y') }}</time> WIB</p>
    </header>

    <dl class="m-0 grid grid-cols-1 gap-3 min-[400px]:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4" aria-label="Ringkasan operasional">
        @foreach ($cards as $card)
            <div @class([
                'rounded-lg border bg-white px-4 py-3',
                'border-slate-200' => $card['tone'] === 'normal',
                'border-amber-200' => $card['tone'] === 'warning',
                'border-red-200' => $card['tone'] === 'late',
                'border-emerald-200' => $card['tone'] === 'done',
            ])>
                <dt class="text-sm text-slate-700">{{ $card['label'] }}</dt>
                <dd @class([
                    'm-0 mt-1 text-2xl font-semibold tabular-nums',
                    'text-indigo-800' => $card['tone'] === 'normal',
                    'text-amber-900' => $card['tone'] === 'warning',
                    'text-red-800' => $card['tone'] === 'late',
                    'text-emerald-800' => $card['tone'] === 'done',
                ])>{{ $card['total'] }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="dashboard-panels mt-5 grid items-start gap-5 xl:grid-cols-2">
        @include('dashboard.priority-orders')

        @if ($distribution !== null)
            <section class="account-card" aria-labelledby="order-status-title">
                <h2 id="order-status-title" class="mt-0">Distribusi status pesanan</h2>
                <p class="text-sm text-slate-600">Semua periode, termasuk pesanan selesai dan batal yang diarsipkan.</p>
                @if ($distributionTotal === 0)
                    <p>Belum ada pesanan.</p>
                @else
                    <ul class="m-0 list-none space-y-3 p-0">
                        @foreach (\App\Enums\OrderStatus::cases() as $status)
                            <li>
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span>{{ $status->label() }}</span>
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
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="production-title" class="mt-0">Ringkasan produksi</h2>
                    <a href="{{ route('production.index') }}">Buka produksi</a>
                </div>
                <p class="text-sm text-slate-600">Tahap terkini pesanan yang tampil di modul Produksi.</p>
                <dl class="m-0 grid grid-cols-2 gap-3">
                    @foreach (\App\Enums\ProductionStatus::cases() as $stage)
                        <div class="rounded-md bg-slate-50 px-3 py-2">
                            <dt class="text-sm"><a href="{{ route('production.index', ['stage' => $stage->value]) }}">{{ $stage->label() }}</a></dt>
                            <dd @class(['m-0 mt-1 text-xl font-semibold tabular-nums', 'text-emerald-800' => $stage === \App\Enums\ProductionStatus::Completed])>
                                {{ $production[$stage->value] }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($stock !== null)
            @include('dashboard.stock-alerts')
        @endif

        @if ($movements !== null)
            <section class="account-card" aria-labelledby="movement-title">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="movement-title" class="mt-0">Pergerakan stok terbaru</h2>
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
                        <li>Belum ada pergerakan stok.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($activity !== null)
            <section class="account-card" aria-labelledby="activity-title">
                <h2 id="activity-title" class="mt-0">Aktivitas terbaru</h2>
                <ul class="m-0 list-none divide-y divide-slate-200 p-0">
                    @forelse ($activity as $event)
                        <li class="flex flex-wrap justify-between gap-2 py-2">
                            <div class="min-w-0 break-words">
                                <span class="block text-sm text-slate-600">{{ $event['label'] }}</span>
                                <a href="{{ $event['url'] }}">{{ $event['detail'] }}</a>
                            </div>
                            <time class="text-sm text-slate-600" datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->format('d/m/Y H:i') }}</time>
                        </li>
                    @empty
                        <li>Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>

@endsection
