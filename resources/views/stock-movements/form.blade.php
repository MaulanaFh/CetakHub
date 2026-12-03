@extends('layouts.app')

@php($correction = isset($stockMovement))
@section('title', $correction ? 'Koreksi Stok' : $type->label())

@section('content')
    <section class="account-card">
        <h1>{{ $correction ? 'Koreksi stok' : $type->label() }}</h1>
        <form class="account-fields" method="POST"
              action="{{ $correction ? route('stock-movements.reverse', $stockMovement) : route('stock-movements.store') }}"
              onsubmit="return confirm('Simpan pergerakan stok ini?')">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ is_string(old('idempotency_key')) && ! $errors->has('idempotency_key') ? old('idempotency_key') : $token }}">
            <x-field-error name="idempotency_key" />
            <x-field-error name="movement" />
            @if ($correction)
                <dl class="account-details">
                    <dt>Transaksi asal</dt><dd>#{{ $stockMovement->id }} ({{ $stockMovement->type->label() }})</dd>
                    <dt>Bahan</dt><dd>{{ $stockMovement->material->name }}</dd>
                    <dt>Pembalikan</dt><dd>{{ $type->label() }} {{ $stockMovement->quantity }} {{ $stockMovement->material->unit }}</dd>
                </dl>
            @else
                <input type="hidden" name="type" value="{{ $type->value }}">
                <x-field-error name="type" />
                <div>
                    <label for="material_id">Bahan aktif</label>
                    <select id="material_id" name="material_id" required>
                        <option value="">Pilih bahan</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}" @selected(old('material_id') == $material->id)>{{ $material->name }} (saldo {{ $material->current_stock }} {{ $material->unit }})</option>
                        @endforeach
                    </select>
                    @if ($materials->isEmpty())<p>Belum ada bahan aktif.</p>@endif
                </div>
                <div>
                    <label for="quantity">Jumlah</label>
                    <input id="quantity" name="quantity" inputmode="decimal" maxlength="15" value="{{ is_scalar(old('quantity')) ? old('quantity') : '' }}" required>
                </div>
            @endif
            <x-field-error name="material_id" />
            <x-field-error name="quantity" />
            <div>
                <label for="notes">Alasan {{ $correction ? 'koreksi' : 'transaksi' }}</label>
                <textarea id="notes" name="notes" class="w-full rounded-md border border-slate-400 p-2" rows="4" maxlength="5000" required>{{ is_scalar(old('notes')) ? old('notes') : '' }}</textarea>
                <x-field-error name="notes" />
            </div>
            <div class="form-actions">
                <button class="button" type="submit" @disabled(! $correction && $materials->isEmpty())>Simpan {{ $correction ? 'koreksi' : 'transaksi' }}</button>
                <a href="{{ route('stock-movements.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
