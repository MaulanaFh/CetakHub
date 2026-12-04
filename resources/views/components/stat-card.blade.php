@props(['label', 'value', 'tone' => 'normal', 'icon' => 'report'])

<div class="stat-card" data-tone="{{ $tone }}">
    <dt>{{ $label }}<span class="stat-icon"><x-icon :name="$icon" /></span></dt>
    <dd>{{ $value }}</dd>
</div>
