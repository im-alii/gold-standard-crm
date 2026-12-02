@extends('layouts.app')
@section('page-title', 'Roles & Permissions')
@section('content')
<div class="card card-gold">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
        <h3 class="card-title fw-bold">Permissions</h3>
        @can('permissions.create')
            <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary btn-sm">New Permission</a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.permissions.index') }}" class="mb-3">
            <div class="input-group" style="max-width: 400px;">
                <input type="text" name="search" class="form-control" placeholder="Search permissions…" value="{{ request('search') }}">
                <button class="btn btn-gold" type="submit">Search</button>
            </div>
        </form>
        @foreach ($grouped as $group => $permissionsInGroup)
            <div class="card card-primary card-outline shadow my-3">
                <div class="card-header flex-wrap py-2">
                    <h3 class="card-title text-capitalize fw-bold">{{ $group }}</h3>
                    <div class="card-tools">
                        <span class="badge text-bg-secondary me-2">{{ $permissionsInGroup->count() }}</span>
                        <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped">
                            <thead>
                                <tr><th>Name</th><th>Guard</th><th>Roles using it</th><th>Created</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($permissionsInGroup as $permission)
                                    <tr>
                                        <td>
                                            <code>{{ $permission->name }}</code>
                                            @if (in_array($permission->name, $corePermissions, true))
                                                <span class="badge text-bg-secondary">core</span>
                                            @endif
                                        </td>
                                        <td>{{ $permission->guard_name }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @forelse ($permission->roles as $role)
                                                    <span class="badge text-bg-success">{{ $role->name }}</span>
                                                @empty
                                                    <span class="text-muted">—</span>
                                                @endforelse
                                            </div>
                                        </td>
                                        <td>{{ $permission->created_at?->format('Y-m-d') }}</td>
                                        <td>
                                            @can('permissions.edit')
                                                <a href="{{ route('admin.permissions.edit', $permission) }}" class="badge text-bg-primary rounded-pill">Edit</a>
                                            @endcan
                                            @can('permissions.delete')
                                                <form method="POST" action="{{ route('admin.permissions.destroy', $permission) }}" class="d-inline js-delete-form"
                                                      data-delete-message="Delete permission {{ $permission->name }}?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="badge text-bg-danger rounded-pill border-0">Delete</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
        @if ($permissions->isEmpty())
            <p class="text-muted">No permissions found.</p>
        @endif
        {{ $permissions->links() }}
    </div>
</div>
@endsection
