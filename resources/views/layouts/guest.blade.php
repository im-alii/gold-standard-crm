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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap">
    <style>
        :root { --gs-gold: #c9a227; --gs-gold-dark: #a8861d; }
        body { font-family: 'Outfit', system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 1.05rem; }
        /* Dark background with a soft gold glow from the top (chosen
           2026-12-04, preview 1): pure CSS gradient, no image. Applies
           to every auth page (login, register, forgot/reset password,
           verify, confirm). */
        body.login-page {
            background:
                radial-gradient(ellipse 90% 55% at 50% 0%, rgba(201, 162, 39, 0.42), rgba(201, 162, 39, 0.10) 45%, transparent 70%),
                linear-gradient(180deg, #232323 0%, #141414 55%, #0a0a0a 100%);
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
        .login-logo img.auth-logo { width: 250px; max-width: 75vw; height: auto; display: block; margin: 0 auto; }
        /* Auth card: plain white, generously rounded, soft deep shadow
           (preview 2 form style) — no gold top border on auth pages.
           overflow: hidden is essential: AdminLTE's .login-card-body
           has its own white background with square corners, and without
           it the body's white corners paint over the card's rounded
           corners so they never show. */
        .login-box .card { border-top: none; border-radius: 2rem; overflow: hidden; box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.35); }
        /* Form title: left-aligned, larger, semibold (preview 2). */
        .login-card-body .login-box-msg { text-align: left; font-size: 1.25rem; font-weight: 600; color: #1a1a1a; padding: 0 0 1.25rem; }
        /* Auth inputs: pill-shaped fields with the icon on the left,
           soft shadow, gold glow on focus. The input-group is styled
           as one unit, so the effect covers login, register,
           forgot/reset password, verify and confirm. */
        .login-card-body .input-group { border-radius: 999px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12); }
        .login-card-body .input-group .input-group-text { background-color: #fff; color: #6c757d; font-size: 1.1rem; padding-left: 1.25rem; border-top-left-radius: 999px; border-bottom-left-radius: 999px; }
        .login-card-body .input-group .form-control { padding: 0.75rem 1.25rem; font-size: 1.05rem; border-top-right-radius: 999px; border-bottom-right-radius: 999px; }
        .login-card-body .input-group:focus-within { box-shadow: 0 0 0 0.2rem rgba(201, 162, 39, 0.25), 0 2px 8px rgba(0, 0, 0, 0.12); }
        .login-card-body .input-group:focus-within .form-control,
        .login-card-body .input-group:focus-within .input-group-text { border-color: var(--gs-gold); }
        .login-card-body .input-group .form-control:focus { box-shadow: none; }
        .login-card-body .btn-gold { border-radius: 999px; padding: 0.8rem 1rem; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15); }
        .login-card-body .btn-gold:hover { box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18); }
        .login-card-body a { color: var(--gs-gold); }
        /* Larger login card than AdminLTE's 360px default, fully
           responsive: it shrinks to the viewport on small screens, with
           tighter padding and smaller fields on phones. */
        .login-box { width: 480px; max-width: calc(100vw - 2rem); }
        .login-card-body { padding: 2.25rem 2rem; }
        .login-logo { margin-bottom: 1.5rem; }
        @media (max-width: 576px) {
            .login-card-body { padding: 1.75rem 1.5rem; }
            .login-logo { margin-bottom: 1rem; }
        }
        @media (max-width: 400px) {
            .login-card-body { padding: 1.5rem 1.25rem; }
            .login-card-body .login-box-msg { font-size: 1.15rem; }
            .login-card-body .input-group .form-control { padding: 0.65rem 1rem; font-size: 1rem; }
            .login-box .card { border-radius: 1.5rem; }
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
