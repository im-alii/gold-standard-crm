<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'The Gold Standard') }}</title>
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    {{-- Same Bootstrap 5.3 + AdminLTE 4 (free, MIT) assets as the authenticated layout. --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4/dist/css/adminlte.min.css">
    <style>
        :root { --gs-gold: #c9a227; --gs-gold-dark: #a8861d; }
        .brand-text { color: var(--gs-gold) !important; }
        .btn-gold { background-color: var(--gs-gold); border-color: var(--gs-gold-dark); color: #1a1a1a; font-weight: 600; }
        .btn-gold:hover { background-color: var(--gs-gold-dark); color: #fff; }
        .text-gold { color: var(--gs-gold) !important; }
        .card-gold { border-top: 3px solid var(--gs-gold); }
        .login-logo a { color: var(--gs-gold); }
        .login-box .card { box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15); }
    </style>
    @stack('styles')
</head>
{{-- AdminLTE guest page: no sidebar, no app-wrapper — the views render a centered login-box. --}}
<body class="login-page bg-body-secondary">
    @yield('content')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@4/dist/js/adminlte.min.js"></script>
    @stack('scripts')
</body>
</html>
