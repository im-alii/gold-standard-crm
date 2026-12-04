@extends('layouts.guest')

@section('content')
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('login') }}"><img src="{{ asset('images/logo-full.png') }}" alt="The Gold Standard" class="auth-logo"></a>
    </div>
    <div class="card card-gold">
        <div class="card-body login-card-body">
            <p class="login-box-msg">Sign in to start your session</p>
            <div id="geo-status" class="alert alert-gold py-2 px-3 mb-3 d-none" role="alert">
                <i class="bi bi-geo-alt-fill"></i> Location captured — you can log in.
            </div>
            <div id="geo-error" class="alert alert-danger py-2 px-3 mb-3 d-none" role="alert">
                Location access is required to log in. Please allow location access for this site in your browser, then <button type="button" class="btn btn-link p-0 align-baseline" id="geo-retry">try again</button>.
            </div>
            <form method="POST" action="{{ route('login') }}" id="login-form">
                @csrf
                <input type="hidden" name="geo_lat" id="geo_lat">
                <input type="hidden" name="geo_lng" id="geo_lng">
                <input type="hidden" name="screen_resolution" id="screen_resolution">
                <input type="hidden" name="timezone" id="timezone">
                <div class="input-group mb-3">
                    <div class="input-group-text"><span class="bi bi-envelope"></span></div>

                    <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                           name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                           placeholder="Email Address">
                    @error('email')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>

                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                           name="password" required autocomplete="current-password" placeholder="Password">
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">{{ __('Remember Me') }}</label>
                </div>
                <button type="submit" id="login-button" class="btn btn-gold w-100" disabled>{{ __('Login') }}</button>
            </form>
            <script>
                (function () {
                    var form = document.getElementById('login-form');
                    var latField = document.getElementById('geo_lat');
                    var lngField = document.getElementById('geo_lng');
                    var loginButton = document.getElementById('login-button');
                    var statusBox = document.getElementById('geo-status');
                    var errorBox = document.getElementById('geo-error');
                    var retryButton = document.getElementById('geo-retry');
                    var submitPending = false;

                    var timezoneField = document.getElementById('timezone');
                    var screenField = document.getElementById('screen_resolution');
                    if (timezoneField) {
                        try { timezoneField.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
                    }
                    if (screenField) { screenField.value = window.screen.width + 'x' + window.screen.height; }

                    function hasLocation() {
                        return latField && lngField && latField.value !== '' && lngField.value !== '';
                    }

                    function showError() {
                        if (errorBox) { errorBox.classList.remove('d-none'); }
                        if (statusBox) { statusBox.classList.add('d-none'); }
                    }

                    function requestLocation() {
                        if (!navigator.geolocation) { showError(); return; }
                        navigator.geolocation.getCurrentPosition(function (pos) {
                            if (latField) { latField.value = pos.coords.latitude; }
                            if (lngField) { lngField.value = pos.coords.longitude; }
                            if (loginButton) { loginButton.disabled = false; }
                            if (errorBox) { errorBox.classList.add('d-none'); }
                            if (statusBox) { statusBox.classList.remove('d-none'); }
                            if (submitPending && form) { form.submit(); }
                        }, function () { showError(); }, { timeout: 10000, maximumAge: 60000 });
                    }

                    if (retryButton) { retryButton.addEventListener('click', requestLocation); }

                    if (form) {
                        form.addEventListener('submit', function (e) {
                            if (!hasLocation()) {
                                e.preventDefault();
                                submitPending = true;
                                requestLocation();
                            }
                        });
                    }

                    requestLocation();
                })();
            </script>
            @if (Route::has('password.request'))
                <p class="mt-3 mb-0 text-center">
                    <a href="{{ route('password.request') }}">{{ __('Forgot Your Password?') }}</a>
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
