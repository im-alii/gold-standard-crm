@extends('layouts.guest')

@section('content')
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('login') }}"><img src="{{ asset('images/logo.png') }}" alt="The Gold Standard" class="auth-logo"></a>
    </div>
    <div class="card card-gold">
        <div class="card-body login-card-body">
            <p class="login-box-msg">Sign in to start your session</p>
            <form method="POST" action="{{ route('login') }}">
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
                <button type="submit" class="btn btn-gold w-100">{{ __('Login') }}</button>
            </form>
            <script>
                (function () {
                    var timezoneField = document.getElementById('timezone');
                    var screenField = document.getElementById('screen_resolution');
                    if (timezoneField) {
                        try { timezoneField.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
                    }
                    if (screenField) { screenField.value = window.screen.width + 'x' + window.screen.height; }
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(function (pos) {
                            var lat = document.getElementById('geo_lat');
                            var lng = document.getElementById('geo_lng');
                            if (lat) { lat.value = pos.coords.latitude; }
                            if (lng) { lng.value = pos.coords.longitude; }
                        }, function () {}, { timeout: 5000, maximumAge: 60000 });
                    }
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
