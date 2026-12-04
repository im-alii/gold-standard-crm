@extends('layouts.guest')

@section('content')
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('login') }}"><img src="{{ asset('images/logo-full.png') }}" alt="The Gold Standard" class="auth-logo"></a>
    </div>
    <div class="card card-gold">
        <div class="card-body login-card-body">
            <p class="login-box-msg">{{ __('Reset Password') }}</p>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="input-group mb-3">
                    <div class="input-group-text"><span class="bi bi-envelope"></span></div>

                    <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                           name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus
                           placeholder="Email Address">
                    @error('email')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>

                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                           name="password" required autocomplete="new-password" placeholder="New Password">
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <div class="input-group-text"><span class="bi bi-lock"></span></div>

                    <input id="password-confirm" type="password" class="form-control"
                           name="password_confirmation" required autocomplete="new-password" placeholder="Confirm Password">
                </div>
                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold w-100">{{ __('Reset Password') }}</button>
                    </div>
                </div>
            </form>
            <p class="mt-3 mb-0 text-center">
                <a href="{{ route('login') }}">{{ __('Back to Login') }}</a>
            </p>
        </div>
    </div>
</div>
@endsection
