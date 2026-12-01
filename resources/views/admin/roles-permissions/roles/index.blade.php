@extends('layouts.app')
@section('page-title', 'Roles & Permissions')
@section('content')
@include('admin.roles-permissions._tabs', ['activeTab' => 'roles'])
<div class="card card-gold">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Roles</h3>
        <a href="{{ route('admin.roles.create') }}" class="badge badge-gold rounded-pill">New Role</a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.roles.index') }}" class="mb-3">
            <div class="input-group" style="max-width: 400px;">
                <input type="text" name="search" class="form-control" placeholder="Search roles…" value="{{ request('search') }}">
                <button class="btn btn-gold" type="submit">Search</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr><th>Name</th><th>Guard</th><th>Users</th><th>Permissions</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr>
                            <td><strong>{{ $role->name }}</strong></td>
                            <td>{{ $role->guard_name }}</td>
                            <td>{{ $role->users_count }}</td>
                            <td>{{ $role->permissions_count }}</td>
                            <td>{{ $role->created_at?->format('Y-m-d') }}</td>
                            <td>
                                <a href="{{ route('admin.roles.edit', $role) }}" class="badge text-bg-primary rounded-pill">Edit</a>
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline"
                                      onsubmit="return confirm('Delete role {{ $role->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="badge text-bg-danger rounded-pill border-0">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No roles found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $roles->links() }}
    </div>
</div>
@endsection
