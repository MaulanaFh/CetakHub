@extends('layouts.app')

@php
    $editing = $material->exists;
    $pageTitle = $editing ? 'Edit Bahan' : 'Tambah Bahan';
@endphp

@section('title', $pageTitle)

@section('content')
    <x-breadcrumb :href="route('materials.index')" label="Persediaan" :current="$pageTitle" />
    <section class="account-card form-card" aria-labelledby="material-title">
        <h1 id="material-title">{{ $pageTitle }}</h1>
        <p>
            {{ $editing ? 'Saldo saat ini '.$material->current_stock.' '.$material->unit.'.' : 'Saldo awal bahan adalah nol.' }}
            Perubahan saldo dicatat melalui pergerakan stok.
        </p>

        <x-field-error name="current_stock" />
        <form class="account-fields" method="POST" action="{{ $editing ? route('materials.update', $material) : route('materials.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div>
                <label for="name">Nama bahan</label>
                <input id="name" name="name" @error('name') aria-invalid="true" aria-describedby="error-name" @enderror type="text" value="{{ is_scalar(old('name', $material->name)) ? old('name', $material->name) : '' }}" maxlength="255" required>
                <x-field-error name="name" id="error-name" />
            </div>
            <div>
                <label for="unit">Satuan</label>
                <input id="unit" name="unit" @error('unit') aria-invalid="true" aria-describedby="error-unit" @enderror type="text" value="{{ is_scalar(old('unit', $material->unit)) ? old('unit', $material->unit) : '' }}" maxlength="255" required>
                <x-field-error name="unit" id="error-unit" />
            </div>
            <div>
                <label for="minimum_stock">Batas minimum</label>
                <input id="minimum_stock" name="minimum_stock" type="text" inputmode="decimal" maxlength="15"
                    value="{{ is_scalar(old('minimum_stock', $material->minimum_stock ?? '0')) ? old('minimum_stock', $material->minimum_stock ?? '0') : '' }}"
                    aria-describedby="minimum-hint{{ $errors->has('minimum_stock') ? ' error-minimum-stock' : '' }}" required
                    @error('minimum_stock') aria-invalid="true" @enderror>
                <p id="minimum-hint" class="form-hint">Gunakan titik untuk pecahan, maksimal tiga angka desimal. Satuan lembar dan buah memakai bilangan bulat.</p>
                <x-field-error name="minimum_stock" id="error-minimum-stock" />
            </div>
            <div class="form-actions">
                <button class="button" type="submit">Simpan Bahan</button>
                <a class="button button-ghost" href="{{ $editing ? route('materials.show', $material) : route('materials.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
