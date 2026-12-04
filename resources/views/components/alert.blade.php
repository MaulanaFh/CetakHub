@props(['tone' => 'info'])

<div {{ $attributes->class(['alert', 'alert-'.$tone, 'flash-success' => $tone === 'success']) }}
    role="{{ $tone === 'error' ? 'alert' : 'status' }}">
    <x-icon :name="$tone === 'success' ? 'check' : 'warning'" />
    <div>{{ $slot }}</div>
</div>
