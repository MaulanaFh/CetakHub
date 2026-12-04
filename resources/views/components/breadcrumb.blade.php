@props(['href', 'label', 'current'])

<nav class="breadcrumb" aria-label="Jejak halaman">
    <a href="{{ $href }}">{{ $label }}</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $current }}</span>
</nav>
