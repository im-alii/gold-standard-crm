{{-- Shared sub-tabs for the Roles & Permissions admin. Pass $activeTab: roles|permissions|users. --}}
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ ($activeTab ?? '') === 'roles' ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">Roles</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($activeTab ?? '') === 'permissions' ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">Permissions</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($activeTab ?? '') === 'users' ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Users</a>
    </li>
</ul>
