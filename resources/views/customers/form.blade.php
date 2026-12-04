<x-breadcrumb :href="route('customers.index')" label="Pelanggan" :current="$title" />
<section class="account-card form-card" aria-labelledby="customer-title">
    <h1 id="customer-title">{{ $title }}</h1>
    <form class="account-fields" method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf
        @if ($customer->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name">Nama pelanggan</label>
            <input id="name" name="name" @error('name') aria-invalid="true" aria-describedby="error-name" @enderror type="text" value="{{ is_string(old('name')) ? old('name') : $customer->name }}" maxlength="255" required>
            <x-field-error name="name" id="error-name" />
        </div>
        <div>
            <label for="phone">Nomor telepon</label>
            <input id="phone" name="phone" @error('phone') aria-invalid="true" aria-describedby="error-phone" @enderror type="tel" value="{{ is_string(old('phone')) ? old('phone') : $customer->phone }}" maxlength="20" required>
            <x-field-error name="phone" id="error-phone" />
        </div>
        <div>
            <label for="email">Email (opsional)</label>
            <input id="email" name="email" @error('email') aria-invalid="true" aria-describedby="error-email" @enderror type="email" value="{{ is_scalar(old('email', $customer->email)) ? old('email', $customer->email) : '' }}" maxlength="255">
            <x-field-error name="email" id="error-email" />
        </div>
        <div>
            <label for="address">Alamat (opsional)</label>
            <textarea id="address" name="address" @error('address') aria-invalid="true" aria-describedby="error-address" @enderror rows="4" maxlength="1000">{{ is_scalar(old('address', $customer->address)) ? old('address', $customer->address) : '' }}</textarea>
            <x-field-error name="address" id="error-address" />
        </div>

        <div class="form-actions">
            <button class="button" type="submit">{{ $customer->exists ? 'Simpan Perubahan' : 'Simpan Pelanggan' }}</button>
            <a class="button button-ghost" href="{{ route('customers.index') }}">Batal</a>
        </div>
    </form>
</section>
