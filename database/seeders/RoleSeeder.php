<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Transfers & queue
            'transfers.create', 'transfers.view.own', 'transfers.view.all',
            'queue.manage',
            // Policies
            'policies.create', 'policies.view.own', 'policies.view.team', 'policies.view.all', 'policies.edit.own',
            // Retention
            'retention.view.assigned', 'retention.call', 'retention.view.all',
            // Chargeback rescue
            'recovery.attempt', 'recovery.verify',
            // Money
            'commissions.view.own', 'commissions.view.team', 'commissions.view.all',
            'commissions.configure', 'commissions.record_payment',
            // Admin
            'users.manage', 'settings.manage', 'vendors.manage', 'reports.export',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $owner = Role::firstOrCreate(['name' => 'Owner']);
        $owner->givePermissionTo(Permission::all());

        $vp = Role::firstOrCreate(['name' => 'VP']);
        $vp->givePermissionTo([
            'policies.view.team', 'policies.view.own', 'policies.create',
            'commissions.view.team', 'commissions.view.own',
            'retention.view.all', 'transfers.view.all', 'reports.export',
        ]);

        $loa = Role::firstOrCreate(['name' => 'LOA']);
        $loa->givePermissionTo([
            'transfers.view.own', 'policies.create', 'policies.view.own', 'policies.edit.own',
            'commissions.view.own',
        ]);

        $vendor = Role::firstOrCreate(['name' => 'Vendor']);
        $vendor->givePermissionTo([
            'transfers.create', 'transfers.view.own',
        ]);

        $retention = Role::firstOrCreate(['name' => 'Retention Officer']);
        $retention->givePermissionTo([
            'retention.view.assigned', 'retention.call', 'recovery.attempt',
        ]);
    }
}
