@extends('layouts.app')

@php
    $editing = $order->exists;
    $pageTitle = $editing ? 'Edit Pesanan' : 'Tambah Pesanan';
@endphp

@section('title', $pageTitle)

@section('content')
    <section class="account-card" aria-labelledby="order-title">
        <h1 id="order-title">{{ $pageTitle }}</h1>
        @if ($editing && ! $editSpecs)
            <p>Pesanan ini hanya mengizinkan perubahan tenggat dan catatan.</p>
        @endif
        @if ($editSpecs && $customers->isEmpty())
            <p>Belum ada pelanggan aktif. <a href="{{ route('customers.create') }}">Tambah pelanggan</a>.</p>
        @endif
        <x-field-error name="order" />
        <form class="account-fields" method="POST" action="{{ $editing ? route('orders.update', $order) : route('orders.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            @if ($editSpecs)
                <div>
                    <label for="customer_id">Pelanggan</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">Pilih pelanggan</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id', $order->customer_id) == $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="customer_id" />
                </div>
                @foreach (['title' => 'Judul pesanan', 'size' => 'Ukuran cetak (opsional)', 'requested_material' => 'Bahan yang diminta (opsional)', 'finishing' => 'Finishing (opsional)'] as $field => $label)
                    <div>
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ is_scalar(old($field, $order->{$field})) ? old($field, $order->{$field}) : '' }}" @required($field === 'title')>
                        <x-field-error :name="$field" />
                    </div>
                @endforeach
                <div>
                    <label for="description">Deskripsi dan spesifikasi</label>
                    <textarea id="description" name="description" class="w-full rounded-md border border-slate-400 p-2" rows="4" maxlength="5000" required>{{ is_scalar(old('description', $order->description)) ? old('description', $order->description) : '' }}</textarea>
                    <x-field-error name="description" />
                </div>
                <div>
                    <label for="quantity">Jumlah pesanan</label>
                    <input id="quantity" name="quantity" type="number" min="1" max="4294967295" step="1" value="{{ is_scalar(old('quantity', $order->quantity)) ? old('quantity', $order->quantity) : '' }}" required>
                    <x-field-error name="quantity" />
                </div>
            @endif
            <div>
                <label for="deadline">Tenggat</label>
                <input id="deadline" name="deadline" type="date" value="{{ is_scalar(old('deadline', $order->deadline?->toDateString())) ? old('deadline', $order->deadline?->toDateString()) : '' }}" required>
                <x-field-error name="deadline" />
            </div>
            <div>
                <label for="notes">Catatan (opsional)</label>
                <textarea id="notes" name="notes" class="w-full rounded-md border border-slate-400 p-2" rows="3" maxlength="5000">{{ is_scalar(old('notes', $order->notes)) ? old('notes', $order->notes) : '' }}</textarea>
                <x-field-error name="notes" />
            </div>
            <div class="form-actions">
                <button class="button" type="submit" @disabled($editSpecs && $customers->isEmpty())>Simpan Pesanan</button>
                <a href="{{ $editing ? route('orders.show', $order) : route('orders.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
