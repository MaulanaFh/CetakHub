<dl class="stats-grid" aria-label="{{ $heading ?? 'Ringkasan hasil filter' }}">
    @foreach ($metrics as $label => $value)
        <x-stat-card :label="$label" :value="$value" />
    @endforeach
</dl>
