<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** One permission per action for the Agents admin. */
    private const AGENT_PERMISSIONS = [
        'agents.view', 'agents.create', 'agents.edit', 'agents.delete',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::AGENT_PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $owner = Role::where('name', 'Owner')->first();

        if ($owner) {
            $owner->givePermissionTo(self::AGENT_PERMISSIONS);
        }

        $vp = Role::where('name', 'VP')->first();

        if ($vp) {
            $vp->givePermissionTo(['agents.view']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::whereIn('name', self::AGENT_PERMISSIONS)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
