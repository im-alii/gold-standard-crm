@extends('layouts.app')

@section('page-title', 'Dashboard')
@section('content')
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-speedometer2"></i> {{ __('Dashboard') }}</h3>
    </div>
    <div class="card-body">
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        <p class="mb-3">{{ __('You are logged in!') }}</p>
        <a href="{{ route('home') }}" class="btn btn-gold">Go to my dashboard</a>
    </div>
</div>
@endsection
