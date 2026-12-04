@extends('layouts.app')

@section('content')
    <x-page-heading :title="trim($__env->yieldContent('title'))" :description="trim($__env->yieldContent('report-description'))" />

    <nav class="report-nav" aria-label="Jenis laporan">
        @can('view-order-report')
            <a @class(['button', 'button-secondary' => ! request()->routeIs('reports.orders')])
               href="{{ route('reports.orders') }}" @if (request()->routeIs('reports.orders')) aria-current="page" @endif>Pesanan</a>
        @endcan
        @can('view-stock-report')
            <a @class(['button', 'button-secondary' => ! request()->routeIs('reports.stock')])
               href="{{ route('reports.stock') }}" @if (request()->routeIs('reports.stock')) aria-current="page" @endif>Persediaan</a>
        @endcan
        @can('view-production-report')
            <a @class(['button', 'button-secondary' => ! request()->routeIs('reports.production')])
               href="{{ route('reports.production') }}" @if (request()->routeIs('reports.production')) aria-current="page" @endif>Produksi</a>
        @endcan
    </nav>

    <section class="filter-panel" aria-label="Filter laporan">
        <p class="mt-0 text-sm text-slate-700">
            @if (isset($filters['from'], $filters['to']))
                Periode {{ $filters['from'] }} sampai {{ $filters['to'] }} WIB, inklusif.
            @elseif (isset($filters['from']))
                Periode mulai {{ $filters['from'] }} WIB.
            @else
                Periode sampai {{ $filters['to'] }} WIB, inklusif.
            @endif
            <span class="block">Periode bawaan 30 hari kalender terakhir, termasuk hari ini.</span>
        </p>
        <form class="account-fields sm:grid-cols-2 lg:grid-cols-3 lg:items-end" method="GET" action="{{ route(request()->route()->getName()) }}">
            @foreach (['from' => 'Tanggal awal', 'to' => 'Tanggal akhir'] as $key => $label)
                <div>
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input id="{{ $key }}" name="{{ $key }}" type="date" value="{{ is_string(old($key)) ? old($key) : ($filters[$key] ?? '') }}"
                        @error($key) aria-invalid="true" aria-describedby="error-{{ $key }}" @enderror>
                    <x-field-error :name="$key" :id="'error-'.$key" />
                </div>
            @endforeach
            @yield('report-filters')
            <div class="form-actions">
                <button class="button" type="submit">Terapkan Filter</button>
                <a class="button button-ghost" href="{{ route(request()->route()->getName()) }}">Reset Filter</a>
            </div>
        </form>
    </section>

    @yield('report-results')
@endsection
