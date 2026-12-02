@extends('layouts.app')

@section('title', 'Detail Pelanggan')

@section('content')
    <section class="account-card" aria-labelledby="customer-title">
        <h1 id="customer-title">{{ $customer->name }}</h1>
        <dl class="account-details">
            <dt>Telepon</dt><dd>{{ $customer->phone }}</dd>
            <dt>Email</dt><dd>{{ $customer->email ?? '—' }}</dd>
            <dt>Alamat</dt><dd class="whitespace-pre-line">{{ $customer->address ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $customer->trashed() ? 'Diarsipkan' : 'Aktif' }}</dd>
        </dl>
        <x-field-error name="customer" />
        <div class="form-actions">
            @include('customers.actions')
            <a href="{{ route('customers.index', ['status' => $customer->trashed() ? 'archived' : 'active']) }}">Kembali ke daftar</a>
        </div>
    </section>
@endsection
