<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - CetakHub</title>
    @if (Vite::isRunningHot() || is_file(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/ui.js'])
    @else
        <style>
            *, *::before, *::after { box-sizing: border-box; }
            body { margin: 0; background: #f1f5f9; color: #0f172a; font: 1rem/1.5 system-ui, sans-serif; overflow-wrap: anywhere; }
            a { color: #3730a3; }
            :focus-visible { outline: 2px solid #4f46e5; outline-offset: 3px; }
            .sidebar { background: #17243b; color: white; padding: 1rem; }
            .sidebar a { color: white; display: inline-flex; align-items: center; gap: .5rem; padding: .4rem; }
            .sidebar [aria-current] { background: #334155; }
            .sidebar-close, .menu-toggle, .drawer-backdrop { display: none; }
            .brand, .form-actions, .account-nav { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }
            .nav-group { margin-block: .5rem; }
            .topbar, .content, .guest-screen { padding: 1rem; min-width: 0; }
            .guest-panel { max-width: 28rem; margin: 3rem auto; }
            .account-card { background: white; padding: 1rem; margin-block: 1rem; }
            .account-fields { display: grid; gap: .75rem; }
            .account-fields label { display: block; }
            input:not([type="checkbox"]), select, textarea { width: 100%; max-width: 100%; padding: .45rem; }
            .table-scroll { max-width: 100%; overflow-x: auto; }
            th, td { text-align: start; padding: .45rem; }
            .button { display: inline-flex; align-items: center; gap: .5rem; padding: .45rem .7rem; min-height: 2.5rem; }
            .field-error, .alert-error { color: #991b1b; }
            .flash-success { color: #166534; }
            .skip-link { position: absolute; transform: translateY(-120%); background: white; padding: .5rem; z-index: 10; }
            .skip-link:focus { transform: none; }
            @media (min-width: 1024px) {
                .app-shell { display: grid; grid-template-columns: 16rem minmax(0, 1fr); min-height: 100vh; }
            }
        </style>
    @endif
</head>
<body>
    @yield('body')
</body>
</html>
