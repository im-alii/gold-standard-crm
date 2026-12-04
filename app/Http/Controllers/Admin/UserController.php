<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:users.view', only: ['index']),
            new Middleware('permission:users.create', only: ['create', 'store']),
            new Middleware('permission:users.edit', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('permission:users.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = User::query()
                ->select(['id', 'name', 'email', 'team_id', 'status', 'last_login_at', 'created_at'])
                ->with(['roles:id,name', 'team:id,name'])
                ->when($request->filled('role'), function ($query) use ($request): void {
                    $query->whereHas('roles', fn ($q) => $q->where('name', $request->input('role')));
                });

            return DataTables::of($query)
                ->editColumn('name', fn (User $user): string => '<strong>'.e($user->name).'</strong>')
                ->addColumn('roles', fn (User $user): string => $user->roles
                    ->map(fn ($role): string => '<span class="badge text-bg-secondary">'.e($role->name).'</span>')
                    ->implode(' '))
                ->addColumn('status', fn (User $user): string => $user->isSuspended()
                    ? '<span class="badge badge-status badge-status-danger">suspended</span>'
                    : '<span class="badge badge-status badge-status-active">active</span>')
                ->addColumn('team', fn (User $user): string => e($user->team?->name ?? '—'))
                ->editColumn('last_login_at', fn (User $user): string => $user->last_login_at?->format('Y-m-d H:i') ?? '—')
                ->addColumn('action', function (User $user): string {
                    $actions = [];

                    if (auth()->user()->can('users.edit')) {
                        $actions[] = '<a href="'.route('admin.users.edit', $user).'" class="badge text-bg-gold rounded-pill">Edit</a>';
                        $label = $user->isSuspended() ? 'Reactivate' : 'Suspend';
                        $badge = $user->isSuspended() ? 'text-bg-gold' : 'text-bg-warning';
                        $actions[] = '<form method="POST" action="'.route('admin.users.toggle-status', $user).'" class="d-inline">'.csrf_field().method_field('PATCH').'<button type="submit" class="badge '.$badge.' rounded-pill border-0" onclick="return confirm(\''.$label.' '.e($user->name).'?\');">'.$label.'</button></form>';
                    }

                    if (auth()->user()->can('users.delete')) {
                        $actions[] = '<form method="POST" action="'.route('admin.users.destroy', $user).'" class="d-inline js-delete-form" data-delete-message="Delete user '.e($user->name).'?">'.csrf_field().method_field('DELETE').'<button type="submit" class="badge text-bg-danger rounded-pill border-0">Delete</button></form>';
                    }

                    return implode(' ', $actions);
                })
                ->rawColumns(['name', 'roles', 'status', 'action'])
                ->make(true);
        }

        return view('admin.roles-permissions.users.index', [
            'roles' => Role::orderBy('name')->get(['id', 'name']),
        ]);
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
            'phone' => ['nullable', 'string', 'max:30'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        // Only an Owner can grant the Owner role, even to someone who
        // holds users.create some other way.
        if (in_array('Owner', $validated['roles'], true) && ! auth()->user()->hasRole('Owner')) {
            return back()->with('error', 'Only an Owner can assign the Owner role.')
                ->withInput();
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'password_text' => $validated['password'],
            'status' => $validated['status'],
            'team_id' => $validated['team_id'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'profile_photo_path' => $request->hasFile('profile_photo')
                ? User::storeProfilePhoto($request->file('profile_photo'))
                : null,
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
            'phone' => ['nullable', 'string', 'max:30'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        // Only an Owner can grant or remove the Owner role, even for
        // someone who holds users.edit some other way.
        $grantingOwner = in_array('Owner', $validated['roles'], true) && ! $user->hasRole('Owner');
        $removingOwner = ! in_array('Owner', $validated['roles'], true) && $user->hasRole('Owner');

        if (($grantingOwner || $removingOwner) && ! auth()->user()->hasRole('Owner')) {
            return back()->with('error', 'Only an Owner can assign or remove the Owner role.')
                ->withInput();
        }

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
            'phone' => $validated['phone'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
            $data['password_text'] = $validated['password'];
        }

        if ($request->hasFile('profile_photo')) {
            $user->deleteProfilePhoto();
            $data['profile_photo_path'] = User::storeProfilePhoto($request->file('profile_photo'));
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
