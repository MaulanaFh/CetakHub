@if (session('success'))
    <x-alert tone="success">{{ session('success') }}</x-alert>
@endif
@if (session('error'))
    <x-alert tone="error">{{ session('error') }}</x-alert>
@endif
@if (isset($errors) && $errors->any())
    <p class="validation-summary alert alert-error" role="alert">
        <x-icon name="warning" />
        <span>Periksa pesan pada formulir dan coba lagi.</span>
    </p>
@endif
