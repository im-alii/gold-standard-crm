<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:users.manage')];
    }

    public function index(Request $request): View
    {
        $roles = Role::orderBy('name')->get(['id', 'name']);

        $users = User::query()
            ->select(['id', 'name', 'email', 'team_id', 'status', 'last_login_at', 'created_at'])
            ->with(['roles:id,name', 'team:id,name'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->input('search').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('email', 'like', $search));
            })
            ->when($request->filled('role'), function ($query) use ($request): void {
                $query->whereHas('roles', fn ($q) => $q->where('name', $request->input('role')));
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.roles-permissions.users.index', compact('users', 'roles'));
    }

    public function create(): View
    {
        return view('admin.roles-permissions.users.create', [
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'status' => ['required', 'in:active,suspended'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
            'team_id' => $validated['team_id'] ?? null,
        ]);
        $user->assignRole($validated['roles']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$user->name}' created.");
    }

    public function edit(User $user): View
    {
        return view('admin.roles-permissions.users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
            'userRoles' => $user->roles()->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'status' => ['required', 'in:active,suspended'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        // Never let the last Owner lose the Owner role.
        if ($user->hasRole('Owner') && ! in_array('Owner', $validated['roles'], true)
            && User::role('Owner')->where('id', '!=', $user->id)->count() === 0) {
            return back()->with('error', 'You cannot remove the Owner role from the last Owner.')
                ->withInput();
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'status' => $validated['status'],
            'team_id' => $validated['team_id'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        $user->syncRoles($validated['roles']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$user->name}' updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        if ($user->email === 'owner@example.test') {
            return redirect()->route('admin.users.index')
                ->with('error', 'The seeded owner account cannot be deleted.');
        }

        if ($user->hasRole('Owner') && User::role('Owner')->count() <= 1) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete the last Owner.');
        }

        $name = $user->name;
        $user->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$name}' deleted.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot suspend your own account.');
        }

        if ($user->email === 'owner@example.test') {
            return redirect()->route('admin.users.index')
                ->with('error', 'The seeded owner account cannot be suspended.');
        }

        $user->update(['status' => $user->isSuspended() ? 'active' : 'suspended']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $state = $user->isSuspended() ? 'suspended' : 'reactivated';

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$user->name}' {$state}.");
    }
}
