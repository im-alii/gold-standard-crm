<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_permissions_table_shows_role_names_as_green_badges(): void
    {
        Permission::create(['name' => 'reports.view.unassigned', 'guard_name' => 'web']);

        $response = $this->actingAs($this->owner())->get('/admin/permissions');

        $response->assertOk();
        $response->assertSee('<span class="badge text-bg-success">Owner</span>', false);
        $response->assertSee('<span class="text-muted">—</span>', false);
    }

    public function test_owner_passes_any_permission_check_without_assignment(): void
    {
        $owner = $this->owner();

        Permission::create(['name' => 'reports.view.custom', 'guard_name' => 'web']);

        $this->assertTrue($owner->can('reports.view.custom'));
        $this->assertTrue($owner->can('users.manage'));
    }

    public function test_non_owner_does_not_get_the_super_admin_bypass(): void
    {
        $vendor = $this->vendor();

        $this->assertFalse($vendor->can('reports.view.custom'));
        $this->assertFalse($vendor->can('users.manage'));
    }

    public function test_owner_bypass_works_through_route_middleware_even_without_the_permission(): void
    {
        $owner = $this->owner();

        Role::findByName('Owner')->revokePermissionTo('users.manage');
        $this->assertFalse($owner->fresh()->hasPermissionTo('users.manage'));

        $this->actingAs($owner)->get('/admin/users')->assertOk();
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

    public function test_creating_a_user_saves_the_text_password(): void
    {
        $response = $this->actingAs($this->owner())->post('/admin/users', [
            'name' => 'New Agent',
            'email' => 'textpass@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'roles' => ['LOA'],
        ]);

        $response->assertRedirect('/admin/users');

        $user = User::where('email', 'textpass@example.test')->firstOrFail();
        $this->assertSame('password123', $user->password_text);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_updating_a_user_without_a_password_keeps_the_text_password(): void
    {
        $agent = User::where('email', 'agent1@example.test')->firstOrFail();

        $this->actingAs($this->owner())->put("/admin/users/{$agent->id}", [
            'name' => 'Agent One',
            'email' => 'agent1@example.test',
            'status' => 'active',
            'roles' => ['LOA'],
        ])->assertRedirect('/admin/users');

        $this->assertSame('password', $agent->fresh()->password_text);
    }

    public function test_updating_a_user_with_a_new_password_updates_the_text_password(): void
    {
        $agent = User::where('email', 'agent1@example.test')->firstOrFail();

        $this->actingAs($this->owner())->put("/admin/users/{$agent->id}", [
            'name' => 'Agent One',
            'email' => 'agent1@example.test',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
            'status' => 'active',
            'roles' => ['LOA'],
        ])->assertRedirect('/admin/users');

        $fresh = $agent->fresh();
        $this->assertSame('newpass456', $fresh->password_text);
        $this->assertTrue(Hash::check('newpass456', $fresh->password));
    }

    public function test_non_owner_cannot_assign_owner_role_to_themselves(): void
    {
        $vp = User::where('email', 'vp@example.test')->firstOrFail();
        $vp->givePermissionTo('users.manage');

        $response = $this->actingAs($vp)->put("/admin/users/{$vp->id}", [
            'name' => 'VP Lead',
            'email' => 'vp@example.test',
            'status' => 'active',
            'roles' => ['VP', 'Owner'],
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse($vp->fresh()->hasRole('Owner'));
    }

    public function test_non_owner_cannot_assign_owner_role_to_another_user(): void
    {
        $vp = User::where('email', 'vp@example.test')->firstOrFail();
        $vp->givePermissionTo('users.manage');

        $response = $this->actingAs($vp)->post('/admin/users', [
            'name' => 'Sneaky Owner',
            'email' => 'sneaky@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'roles' => ['Owner'],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.test']);
    }

    public function test_non_owner_cannot_remove_owner_role(): void
    {
        $vp = User::where('email', 'vp@example.test')->firstOrFail();
        $vp->givePermissionTo('users.manage');
        $owner = $this->owner();

        $response = $this->actingAs($vp)->put("/admin/users/{$owner->id}", [
            'name' => 'Bonn Quiroz',
            'email' => 'owner@example.test',
            'status' => 'active',
            'roles' => ['VP'],
        ]);

        $response->assertSessionHas('error');
        $this->assertTrue($owner->fresh()->hasRole('Owner'));
    }

    public function test_owner_can_assign_owner_role(): void
    {
        $response = $this->actingAs($this->owner())->post('/admin/users', [
            'name' => 'Second Owner',
            'email' => 'owner2@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'roles' => ['Owner'],
        ]);

        $response->assertRedirect('/admin/users');

        $user = User::where('email', 'owner2@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('Owner'));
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

    private function datatablesParams(string $search, int $orderColumn = 0): array
    {
        return [
            'draw' => '1',
            'start' => '0',
            'length' => '10',
            'search' => ['value' => $search, 'regex' => 'false'],
            'order' => [['column' => (string) $orderColumn, 'dir' => 'asc']],
        ];
    }

    private function datatablesColumns(array $columns): array
    {
        $out = [];

        // Each entry: [column name, searchable, orderable] — mirrors the JS config.
        foreach ($columns as [$name, $searchable, $orderable]) {
            $out[] = [
                'data' => $name,
                'name' => $name,
                'searchable' => $searchable ? 'true' : 'false',
                'orderable' => $orderable ? 'true' : 'false',
                'search' => ['value' => '', 'regex' => 'false'],
            ];
        }

        return $out;
    }

    private function datatablesGet(string $uri, array $params): array
    {
        $response = $this->actingAs($this->owner())->call(
            'GET',
            $uri,
            $params,
            [],
            [],
            ['HTTP_X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();

        return $response->json();
    }

    public function test_roles_datatables_server_side_json(): void
    {
        $params = $this->datatablesParams('Owner');
        $params['columns'] = $this->datatablesColumns([
            ['name', true, true],
            ['guard_name', true, true],
            ['users_count', false, true],
            ['permissions_count', false, true],
            ['created_at', true, true],
            ['action', false, false],
        ]);

        $json = $this->datatablesGet('/admin/roles', $params);

        $this->assertEquals(5, $json['recordsTotal']);
        $this->assertEquals(1, $json['recordsFiltered']);
        $this->assertStringContainsString('Owner', strip_tags($json['data'][0]['name']));
        $this->assertStringContainsString('Edit', $json['data'][0]['action']);
        $this->assertStringContainsString('Delete', $json['data'][0]['action']);
    }

    public function test_users_datatables_server_side_json_and_role_filter(): void
    {
        $params = $this->datatablesParams('agent1');
        $params['columns'] = $this->datatablesColumns([
            ['name', true, true],
            ['email', true, true],
            ['roles', false, false],
            ['status', false, false],
            ['team', false, false],
            ['last_login_at', true, true],
            ['action', false, false],
        ]);

        $json = $this->datatablesGet('/admin/users', $params);

        $this->assertEquals(6, $json['recordsTotal']);
        $this->assertEquals(1, $json['recordsFiltered']);
        $this->assertStringContainsString('agent1@example.test', $json['data'][0]['email']);

        $params = $this->datatablesParams('');
        $params['columns'] = $this->datatablesColumns([
            ['name', true, true],
            ['email', true, true],
            ['roles', false, false],
            ['status', false, false],
            ['team', false, false],
            ['last_login_at', true, true],
            ['action', false, false],
        ]);
        $params['role'] = 'Owner';

        $json = $this->datatablesGet('/admin/users', $params);

        $this->assertEquals(1, $json['recordsFiltered']);
        $this->assertStringContainsString('owner@example.test', $json['data'][0]['email']);
    }

    public function test_roles_and_users_pages_render_datatables_tables(): void
    {
        $this->actingAs($this->owner())->get('/admin/roles')
            ->assertOk()
            ->assertSee('id="roles-table"', false)
            ->assertSee('DataTable', false);

        $this->actingAs($this->owner())->get('/admin/users')
            ->assertOk()
            ->assertSee('id="users-table"', false)
            ->assertSee('role-filter', false);
    }
}
