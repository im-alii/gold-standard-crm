@extends('layouts.app')
@section('page-title', 'Roles & Permissions')
@section('content')
@include('admin.roles-permissions._tabs', ['activeTab' => 'users'])
<div class="card card-gold">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Users</h3>
        <a href="{{ route('admin.users.create') }}" class="badge badge-gold rounded-pill">New User</a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-3">
            <div class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search name or email…" value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-gold" type="submit">Filter</button>
                </div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Roles</th><th>Status</th><th>Team</th><th>Last login</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @foreach ($user->roles as $role)
                                    <span class="badge text-bg-secondary">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td>
                                @if ($user->isSuspended())
                                    <span class="badge text-bg-danger">suspended</span>
                                @else
                                    <span class="badge text-bg-success">active</span>
                                @endif
                            </td>
                            <td>{{ $user->team?->name ?? '—' }}</td>
                            <td>{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                                <a href="{{ route('admin.users.edit', $user) }}" class="badge text-bg-primary rounded-pill">Edit</a>
                                <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="badge {{ $user->isSuspended() ? 'text-bg-success' : 'text-bg-warning' }} rounded-pill border-0"
                                            onclick="return confirm('{{ $user->isSuspended() ? 'Reactivate' : 'Suspend' }} {{ $user->name }}?');">
                                        {{ $user->isSuspended() ? 'Reactivate' : 'Suspend' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline"
                                      onsubmit="return confirm('Delete user {{ $user->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="badge text-bg-danger rounded-pill border-0">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</div>
@endsection
