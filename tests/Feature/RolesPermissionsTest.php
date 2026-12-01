<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    private function owner(): User
    {
        return User::where('email', 'owner@example.test')->firstOrFail();
    }

    private function vendor(): User
    {
        return User::where('email', 'vendor@example.test')->firstOrFail();
    }

    public function test_seeder_creates_five_roles_and_twenty_five_permissions(): void
    {
        $this->assertEquals(5, Role::count());
        $this->assertEquals(25, Permission::count());
        $this->assertTrue($this->owner()->hasPermissionTo('roles.manage'));
        $this->assertTrue($this->owner()->hasPermissionTo('permissions.manage'));
        $this->assertTrue($this->owner()->hasPermissionTo('users.manage'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertEquals(5, Role::count());
        $this->assertEquals(25, Permission::count());
    }

    public function test_owner_can_open_all_three_admin_tabs(): void
    {
        $this->actingAs($this->owner());

        $this->get('/admin/roles')->assertOk()->assertSee('Roles');
        $this->get('/admin/permissions')->assertOk()->assertSee('Permissions');
        $this->get('/admin/users')->assertOk()->assertSee('Users');
        $this->get('/admin')->assertRedirect('/admin/roles');
    }

    public function test_non_owner_gets_403_on_admin_pages(): void
    {
        $this->actingAs($this->vendor());

        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/permissions')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_loa_gets_403_on_admin_pages(): void
    {
        $loa = User::where('email', 'agent1@example.test')->firstOrFail();

        $this->actingAs($loa)->get('/admin/users')->assertForbidden();
    }

    public function test_owner_can_create_role_and_sync_permissions_from_db(): void
    {
        $response = $this->actingAs($this->owner())->post('/admin/roles', [
            'name' => 'Team Lead',
            'permissions' => ['transfers.view.all', 'policies.view.team'],
        ]);

        $response->assertRedirect('/admin/roles');

        $role = Role::where('name', 'Team Lead')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('transfers.view.all'));
        $this->assertTrue($role->hasPermissionTo('policies.view.team'));
        $this->assertFalse($role->hasPermissionTo('commissions.view.all'));
    }

    public function test_core_role_delete_is_blocked(): void
    {
        $ownerRole = Role::where('name', 'Owner')->firstOrFail();

        $response = $this->actingAs($this->owner())->delete("/admin/roles/{$ownerRole->id}");

        $response->assertRedirect('/admin/roles');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['name' => 'Owner']);
    }

    public function test_custom_role_with_users_cannot_be_deleted(): void
    {
        $owner = $this->owner();
        $role = Role::create(['name' => 'Auditor', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($owner)->delete("/admin/roles/{$role->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['name' => 'Auditor']);
    }

    public function test_custom_role_without_users_can_be_deleted(): void
    {
        $role = Role::create(['name' => 'Auditor', 'guard_name' => 'web']);

        $this->actingAs($this->owner())->delete("/admin/roles/{$role->id}")
            ->assertRedirect('/admin/roles');

        $this->assertDatabaseMissing('roles', ['name' => 'Auditor']);
    }

    public function test_owner_can_create_and_delete_a_custom_permission(): void
    {
        $this->actingAs($this->owner())->post('/admin/permissions', [
            'name' => 'reports.view.custom',
        ])->assertRedirect('/admin/permissions');

        $permission = Permission::where('name', 'reports.view.custom')->firstOrFail();

        // Detaches cleanly from roles: give it to a role first, then delete.
        $role = Role::where('name', 'VP')->firstOrFail();
        $role->givePermissionTo($permission);

        $this->actingAs($this->owner())->delete("/admin/permissions/{$permission->id}")
            ->assertRedirect('/admin/permissions');

        $this->assertDatabaseMissing('permissions', ['name' => 'reports.view.custom']);
        $this->assertFalse($role->fresh()->permissions->contains('name', 'reports.view.custom'));
    }

    public function test_core_permission_delete_is_blocked(): void
    {
        $permission = Permission::where('name', 'transfers.create')->firstOrFail();

        $response = $this->actingAs($this->owner())->delete("/admin/permissions/{$permission->id}");

        $response->assertRedirect('/admin/permissions');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('permissions', ['name' => 'transfers.create']);
    }

    public function test_core_permission_rename_is_blocked(): void
    {
        $permission = Permission::where('name', 'transfers.create')->firstOrFail();

        $response = $this->actingAs($this->owner())->put("/admin/permissions/{$permission->id}", [
            'name' => 'transfers.renamed',
        ]);

        $response->assertRedirect('/admin/permissions');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('permissions', ['name' => 'transfers.create']);
        $this->assertDatabaseMissing('permissions', ['name' => 'transfers.renamed']);
    }

    public function test_owner_can_create_user_with_roles_from_db(): void
    {
        $response = $this->actingAs($this->owner())->post('/admin/users', [
            'name' => 'New Agent',
            'email' => 'newagent@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'roles' => ['LOA'],
        ]);

        $response->assertRedirect('/admin/users');

        $user = User::where('email', 'newagent@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('LOA'));
    }

    public function test_owner_cannot_delete_themselves_or_the_seeded_owner(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->delete("/admin/users/{$owner->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['email' => 'owner@example.test']);
    }

    public function test_owner_can_suspend_and_reactivate_a_user(): void
    {
        $agent = User::where('email', 'agent1@example.test')->firstOrFail();

        $this->actingAs($this->owner())->patch("/admin/users/{$agent->id}/toggle-status")
            ->assertRedirect('/admin/users');
        $this->assertTrue($agent->fresh()->isSuspended());

        $this->actingAs($this->owner())->patch("/admin/users/{$agent->id}/toggle-status")
            ->assertRedirect('/admin/users');
        $this->assertFalse($agent->fresh()->isSuspended());
    }

    public function test_permissions_pagination_uses_bootstrap_markup(): void
    {
        // 'zzz.*' sorts last alphabetically, so it lands on page 2 (25 per page).
        Permission::create(['name' => 'zzz.pagination', 'guard_name' => 'web']);

        $this->actingAs($this->owner())->get('/admin/permissions')
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertDontSee('Pagination Navigation', false);

        $this->actingAs($this->owner())->get('/admin/permissions?page=2')
            ->assertOk()
            ->assertSee('zzz.pagination');
    }
}
