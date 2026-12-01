<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\RetentionCase;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    public function test_owner_sees_roles_permissions_treeview_expanded_on_admin_pages(): void
    {
        $owner = User::where('email', 'owner@example.test')->firstOrFail();

        $response = $this->actingAs($owner)->get('/admin/roles');

        $response->assertOk();
        $response->assertSee('nav-treeview', false);
        $response->assertSee('menu-open', false);
        $response->assertSee(route('admin.roles.index'), false);
        $response->assertSee(route('admin.permissions.index'), false);
        $response->assertSee(route('admin.users.index'), false);
        $response->assertSee('Bonn Quiroz');
        $response->assertSee('Owner');
    }

    public function test_vendor_does_not_see_administration_treeview(): void
    {
        $vendor = User::where('email', 'vendor@example.test')->firstOrFail();

        $response = $this->actingAs($vendor)->get('/dashboard/vendor');

        $response->assertOk();
        $response->assertDontSee('nav-treeview', false);
        $response->assertDontSee('Roles &amp; Permissions', false);
        $response->assertSee('Transfer Desk');
    }

    public function test_retention_officer_sees_open_cases_badge(): void
    {
        $officer = User::where('email', 'retention@example.test')->firstOrFail();
        $vendor = Vendor::create(['name' => 'Test Vendor']);

        for ($i = 0; $i < 2; $i++) {
            $policy = Policy::create(['vendor_id' => $vendor->id]);
            RetentionCase::create(['policy_id' => $policy->id, 'officer_id' => $officer->id, 'status' => 'open']);
        }

        $closedPolicy = Policy::create(['vendor_id' => $vendor->id]);
        RetentionCase::create(['policy_id' => $closedPolicy->id, 'officer_id' => $officer->id, 'status' => 'closed']);

        $response = $this->actingAs($officer)->get('/dashboard/retention');

        $response->assertOk();
        $response->assertSee('nav-badge badge text-bg-danger">2<', false);
    }

    public function test_retention_officer_without_open_cases_sees_no_badge(): void
    {
        $officer = User::where('email', 'retention@example.test')->firstOrFail();

        $response = $this->actingAs($officer)->get('/dashboard/retention');

        $response->assertOk();
        $response->assertDontSee('nav-badge', false);
    }
}
