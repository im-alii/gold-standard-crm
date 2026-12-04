@extends('layouts.guest')

@section('content')
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('login') }}"><img src="{{ asset('images/logo-full.png') }}" alt="The Gold Standard" class="auth-logo"></a>
    </div>
    <div class="card card-gold">
        <div class="card-body login-card-body">
            <p class="login-box-msg">{{ __('Confirm Password') }}</p>
            <p class="text-muted">{{ __('Please confirm your password before continuing.') }}</p>
            <form method="POST" action="{{ route('password.confirm') }}">
                @csrf
                <div class="input-group mb-3">
                    <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>

                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                           name="password" required autocomplete="current-password" placeholder="Password">
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold w-100">{{ __('Confirm Password') }}</button>
                    </div>
                </div>
            </form>
            @if (Route::has('password.request'))
                <p class="mt-3 mb-0 text-center">
                    <a href="{{ route('password.request') }}">{{ __('Forgot Your Password?') }}</a>
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
