<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'The Gold Standard') }}</title>
    {{-- Same Bootstrap 5.3 + AdminLTE 4 (free, MIT) assets as the authenticated layout. --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4/dist/css/adminlte.min.css">
    <style>
        :root { --gs-gold: #c9a227; --gs-gold-dark: #a8861d; }
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        /* Full-screen wallpaper background on every auth page (login,
           register, forgot/reset password): covers any screen size,
           centered, with a dark overlay so the white card stays readable. */
        body.login-page {
            background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url("{{ asset('images/auth-background.jpg') }}");
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
        }
        @media (max-width: 768px) {
            body.login-page { background-attachment: scroll; }
        }
        .brand-text { color: var(--gs-gold) !important; }
        .btn-gold { background-color: var(--gs-gold); border-color: var(--gs-gold-dark); color: #1a1a1a; font-weight: 600; }
        .btn-gold:hover { background-color: var(--gs-gold-dark); color: #fff; }
        .text-gold { color: var(--gs-gold) !important; }
        .card-gold { border-top: 3px solid var(--gs-gold); }
        .login-logo a { color: var(--gs-gold); }
        .login-logo img.auth-logo { width: 230px; max-width: 75vw; height: auto; display: block; margin: 0 auto; }
        .login-box .card { box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15); }
        /* Auth inputs: soft shadow on every field, gold glow on focus.
           The input-group is styled as one unit (field + icon addon),
           so the effect covers login, register, forgot/reset password,
           verify and confirm — every page that uses this layout. */
        .login-card-body .input-group { border-radius: 0.375rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12); }
        .login-card-body .input-group:focus-within { box-shadow: 0 0 0 0.2rem rgba(201, 162, 39, 0.25), 0 2px 8px rgba(0, 0, 0, 0.12); }
        .login-card-body .input-group:focus-within .form-control,
        .login-card-body .input-group:focus-within .input-group-text { border-color: var(--gs-gold); }
        .login-card-body .input-group .form-control:focus { box-shadow: none; }
        .login-card-body .btn-gold { box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15); }
        .login-card-body .btn-gold:hover { box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18); }
        /* Slightly larger login card than AdminLTE's 360px default, still
           fully responsive: it shrinks to the viewport on small screens. */
        .login-box { width: 420px; max-width: calc(100vw - 2rem); }
        .login-card-body { padding: 2rem 1.75rem; }
        .login-logo { margin-bottom: 1.5rem; }
        @media (max-width: 576px) {
            .login-card-body { padding: 1.5rem 1.25rem; }
            .login-logo { margin-bottom: 1rem; }
        }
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
