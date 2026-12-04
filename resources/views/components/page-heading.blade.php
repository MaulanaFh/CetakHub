@props(['title', 'description' => null])

<header {{ $attributes->class('page-heading') }}>
    <div>
        <h1>{{ $title }}</h1>
        @if ($description)<p>{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="form-actions">{{ $slot }}</div>
    @endif
</header>
