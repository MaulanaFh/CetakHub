@props(['href' => null])

@if ($href)
    <a class="brand" href="{{ $href }}">
        <span class="brand-symbol"><x-icon name="print" /></span>
        <span>CetakHub</span>
    </a>
@else
    <div class="brand">
        <span class="brand-symbol"><x-icon name="print" /></span>
        <span>CetakHub</span>
    </div>
@endif
