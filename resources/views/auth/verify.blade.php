@extends('layouts.guest')

@section('content')
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('login') }}"><img src="{{ asset('images/logo-full.png') }}" alt="The Gold Standard" class="auth-logo"></a>
    </div>
    <div class="card card-gold">
        <div class="card-body login-card-body">
            <p class="login-box-msg">{{ __('Verify Your Email Address') }}</p>
            @if (session('resent'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ __('A fresh verification link has been sent to your email address.') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <p class="text-muted">
                {{ __('Before proceeding, please check your email for a verification link.') }}
                {{ __('If you did not receive the email') }},
            </p>
            <form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
                @csrf
                <button type="submit" class="btn btn-gold w-100">{{ __('click here to request another') }}</button>
            </form>
            <p class="mt-3 mb-0 text-center">
                <a href="{{ route('login') }}">{{ __('Back to Login') }}</a>
            </p>
        </div>
    </div>
</div>
@endsection
