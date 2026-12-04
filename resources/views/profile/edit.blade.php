@extends('layouts.app')
@section('page-title', 'My Profile')
@section('content')
<div class="card card-gold">
    <div class="card-header"><h3 class="card-title">My Profile</h3></div>
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <img src="{{ $user->profilePhotoUrl() }}" alt="Profile photo" class="rounded-circle" style="width: 5rem; height: 5rem; object-fit: cover;">
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required maxlength="255">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" value="{{ $user->email }}" disabled>
                </div>
            </div>
            <div class="mb-3">
                <label for="profile_photo" class="form-label">Profile photo</label>
                <input type="file" name="profile_photo" id="profile_photo" class="form-control @error('profile_photo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                @error('profile_photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="form-text">Leave empty to keep the current photo. No photo? The default gold avatar shows.</div>
            </div>
            <button type="submit" class="btn btn-gold">Save Profile</button>
        </form>
    </div>
</div>
@endsection
