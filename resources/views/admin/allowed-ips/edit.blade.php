@extends('layouts.app')
@section('page-title', 'Edit IP')
@section('content')
<div class="card card-gold card-outline shadow">
    <div class="card-header"><h3 class="card-title">Edit IP</h3></div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('admin.allowed-ips.update', $allowedIp) }}">
            @csrf
            @method('PUT')
            @include('admin.allowed-ips._form', ['allowedIp' => $allowedIp])
            <button type="submit" class="btn btn-gold">Save Changes</button>
            <a href="{{ route('admin.allowed-ips.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection
