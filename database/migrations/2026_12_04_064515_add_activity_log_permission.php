<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Permission::firstOrCreate(['name' => 'activity_log.view', 'guard_name' => 'web']);

        $owner = Role::where('name', 'Owner')->first();

        if ($owner) {
            $owner->givePermissionTo('activity_log.view');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::where('name', 'activity_log.view')->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
