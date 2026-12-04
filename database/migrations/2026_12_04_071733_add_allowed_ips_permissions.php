<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Permissions for the Allowed IPs tab (one per action, like Users/Roles/Agents). */
    public const PERMISSIONS = [
        'allowed_ips.view', 'allowed_ips.create', 'allowed_ips.edit', 'allowed_ips.delete',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $owner = Role::where('name', 'Owner')->first();

        if ($owner) {
            $owner->givePermissionTo(self::PERMISSIONS);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSIONS)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
