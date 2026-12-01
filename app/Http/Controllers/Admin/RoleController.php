<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:roles.manage')];
    }

    /**
     * Group all permissions by their prefix (the part before the first dot)
     * for the checkbox matrix on the create/edit forms.
     *
     * @return array<string, Collection<int, Permission>>
     */
    public static function groupedPermissions(): array
    {
        return Permission::orderBy('name')->get()
            ->groupBy(fn (Permission $permission): string => Str::before($permission->name, '.'))
            ->sortKeys()
            ->all();
    }

    public function index(Request $request): View
    {
        $roles = Role::query()
            ->select(['id', 'name', 'guard_name', 'created_at'])
            ->withCount(['users', 'permissions'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->input('search').'%');
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.roles-permissions.roles.index', compact('roles'));
    }

    public function create(): View
    {
        return view('admin.roles-permissions.roles.create', [
            'groupedPermissions' => self::groupedPermissions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        $role->syncPermissions($validated['permissions'] ?? []);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' created.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles-permissions.roles.edit', [
            'role' => $role,
            'groupedPermissions' => self::groupedPermissions(),
            'rolePermissions' => $role->permissions()->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,'.$role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, RoleSeeder::CORE_ROLES, true)) {
            return redirect()->route('admin.roles.index')
                ->with('error', "Core role '{$role->name}' cannot be deleted.");
        }

        if ($role->users()->count() > 0) {
            return redirect()->route('admin.roles.index')
                ->with('error', "Role '{$role->name}' still has users. Remove its users first.");
        }

        $role->permissions()->detach();
        $role->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' deleted.");
    }
}
