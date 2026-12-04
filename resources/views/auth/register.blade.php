@extends('layouts.guest')

@section('content')
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('login') }}"><img src="{{ asset('images/logo.png') }}" alt="The Gold Standard" class="auth-logo"></a>
    </div>
    <div class="card card-gold">
        <div class="card-body login-card-body">
            <p class="login-box-msg">{{ __('Register') }}</p>
            {{-- Public registration is disabled (see routes/web.php): users are
                 created by the Owner in Admin > Roles & Permissions > Users.
                 This view is kept in the AdminLTE guest style in case it is
                 ever rendered; its route still returns 404. --}}
            <div class="alert alert-warning" role="alert">
                {{ __('Public registration is disabled. Please ask the Owner to create your account.') }}
            </div>
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="input-group mb-3">
                    <input id="name" type="text" class="form-control @error('name') is-invalid @enderror"
                           name="name" value="{{ old('name') }}" required autocomplete="name" autofocus
                           placeholder="Name">
                    <div class="input-group-text"><span class="bi bi-person"></span></div>
                    @error('name')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                           name="email" value="{{ old('email') }}" required autocomplete="email"
                           placeholder="Email Address">
                    <div class="input-group-text"><span class="bi bi-envelope"></span></div>
                    @error('email')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                           name="password" required autocomplete="new-password" placeholder="Password">
                    <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <input id="password-confirm" type="password" class="form-control"
                           name="password_confirmation" required autocomplete="new-password" placeholder="Confirm Password">
                    <div class="input-group-text"><span class="bi bi-lock"></span></div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold w-100">{{ __('Register') }}</button>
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
