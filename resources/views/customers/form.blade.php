<section class="account-card" aria-labelledby="customer-title">
    <h1 id="customer-title">{{ $title }}</h1>
    <form class="account-fields" method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf
        @if ($customer->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name">Nama pelanggan</label>
            <input id="name" name="name" type="text" value="{{ is_string(old('name')) ? old('name') : $customer->name }}" maxlength="255" required>
            <x-field-error name="name" />
        </div>
        <div>
            <label for="phone">Nomor telepon</label>
            <input id="phone" name="phone" type="tel" value="{{ is_string(old('phone')) ? old('phone') : $customer->phone }}" maxlength="20" required>
            <x-field-error name="phone" />
        </div>
        <div>
            <label for="email">Email (opsional)</label>
            <input id="email" name="email" type="email" value="{{ is_scalar(old('email', $customer->email)) ? old('email', $customer->email) : '' }}" maxlength="255">
            <x-field-error name="email" />
        </div>
        <div>
            <label for="address">Alamat (opsional)</label>
            <textarea id="address" name="address" class="w-full rounded-md border border-slate-400 p-2" rows="4" maxlength="1000">{{ is_scalar(old('address', $customer->address)) ? old('address', $customer->address) : '' }}</textarea>
            <x-field-error name="address" />
        </div>

        <div class="form-actions">
            <button class="button" type="submit">{{ $customer->exists ? 'Simpan Perubahan' : 'Simpan Pelanggan' }}</button>
            <a href="{{ route('customers.index') }}">Batal</a>
        </div>
    </form>
</section>
