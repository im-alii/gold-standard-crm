<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** The old umbrella permissions, replaced by one per action. */
    private const MANAGE_PERMISSIONS = [
        'users.manage',
        'roles.manage',
        'permissions.manage',
    ];

    /** One permission per action for each admin resource. */
    private const CRUD_PERMISSIONS = [
        'users.view', 'users.create', 'users.edit', 'users.delete',
        'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
        'permissions.view', 'permissions.create', 'permissions.edit', 'permissions.delete',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Permission::whereIn('name', self::MANAGE_PERMISSIONS)->delete();

        foreach (self::CRUD_PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $owner = Role::where('name', 'Owner')->first();

        if ($owner) {
            $owner->givePermissionTo(self::CRUD_PERMISSIONS);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::whereIn('name', self::CRUD_PERMISSIONS)->delete();

        foreach (self::MANAGE_PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $owner = Role::where('name', 'Owner')->first();

        if ($owner) {
            $owner->givePermissionTo(self::MANAGE_PERMISSIONS);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
