@props(['name', 'id' => null])

@error($name)
    <p class="field-error" @if ($id) id="{{ $id }}" @else role="alert" @endif>{{ $message }}</p>
@enderror
