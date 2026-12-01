{{-- Shared sub-tabs for the Roles & Permissions admin. Pass $activeTab: roles|permissions|users. --}}
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ ($activeTab ?? '') === 'roles' ? 'active' : '' }}" href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-lock me-1"></i>Roles</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($activeTab ?? '') === 'permissions' ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}"><i class="bi bi-key me-1"></i>Permissions</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($activeTab ?? '') === 'users' ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-people me-1"></i>Users</a>
    </li>
</ul>
