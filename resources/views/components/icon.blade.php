@props(['name'])

<svg {{ $attributes->class('ui-icon') }} width="20" height="20" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('dashboard') <rect x="3" y="3" width="7" height="7" rx="1.4" /><rect x="14" y="3" width="7" height="7" rx="1.4" /><rect x="3" y="14" width="7" height="7" rx="1.4" /><rect x="14" y="14" width="7" height="7" rx="1.4" /> @break
        @case('orders') <rect x="5" y="4" width="14" height="17" rx="2" /><path d="M9 4V3h6v1M9 9h6m-6 4h6m-6 4h3" /> @break
        @case('users') <circle cx="9" cy="8" r="3" /><path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2m1-15a3 3 0 0 1 0 6m2 3a4 4 0 0 1 3 4v2" /> @break
        @case('account') <rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="8.5" cy="10" r="1.5" /><path d="M6 15a2.5 2.5 0 0 1 5 0m3-5h4m-4 4h4" /> @break
        @case('box') <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Zm0 9 8-4.5m-8 4.5L4 7.5m8 4.5v9M8 5.25l8 4.5" /> @break
        @case('stock') <path d="M4 7h15m-4-4 4 4-4 4m5 6H5m4-4-4 4 4 4" /> @break
        @case('print') <path d="M7 8V3h10v5m-10 9H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M7 14h10v7H7zM17 11h1" /> @break
        @case('report') <path d="M4 4v16h16M8 15v-3m5 3V8m5 7V5" /> @break
        @case('lock') <rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v2" /> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M7 3v4m10-4v4M3 10h18m-13 5h2m4 0h2" /> @break
        @case('clock') <circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /> @break
        @case('check') <path d="m5 12 4 4L19 6" /> @break
        @case('warning') <path d="m12 3 10 17H2L12 3Zm0 6v4m0 3h.01" /> @break
        @case('plus') <path d="M12 5v14M5 12h14" /> @break
        @case('download') <path d="M12 3v12m-4-4 4 4 4-4M4 16v4h16v-4" /> @break
        @case('logout') <path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5m4-4 4-4-4-4m-5 4h9" /> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16" /> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18" /> @break
        @default <path d="M4 6h16v13H4zM4 14h5l1 2h4l1-2h5" />
    @endswitch
</svg>
