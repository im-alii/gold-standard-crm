@extends('layouts.app')
@section('page-title', 'Edit Role')
@section('content')
@include('admin.roles-permissions._tabs', ['activeTab' => 'roles'])
<div class="card card-gold">
    <div class="card-header"><h3 class="card-title">Edit Role: {{ $role->name }}</h3></div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('admin.roles.update', $role) }}">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label for="name" class="form-label">Role name</label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $role->name) }}" required maxlength="255">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <h5>Permissions</h5>
            @include('admin.roles-permissions._permission-matrix', ['groupedPermissions' => $groupedPermissions, 'selected' => old('permissions', $rolePermissions)])
            <button type="submit" class="badge badge-gold rounded-pill border-0 fs-6 px-3 py-2">Save Role</button>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection
