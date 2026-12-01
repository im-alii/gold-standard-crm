@extends('layouts.app')
@section('page-title', 'New Role')
@section('content')
@include('admin.roles-permissions._tabs', ['activeTab' => 'roles'])
<div class="card card-gold">
    <div class="card-header"><h3 class="card-title">New Role</h3></div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('admin.roles.store') }}">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Role name</label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Team Lead">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <h5>Permissions</h5>
            @include('admin.roles-permissions._permission-matrix', ['groupedPermissions' => $groupedPermissions, 'selected' => old('permissions', [])])
            <button type="submit" class="badge badge-gold rounded-pill border-0 fs-6 px-3 py-2">Create Role</button>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection
