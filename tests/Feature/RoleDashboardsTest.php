<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    public function test_each_role_lands_on_its_own_dashboard(): void
    {
        $cases = [
            ['owner@example.test', '/dashboard/owner'],
            ['vp@example.test', '/dashboard/vp'],
            ['agent1@example.test', '/dashboard/closer'],
            ['vendor@example.test', '/dashboard/vendor'],
            ['retention@example.test', '/dashboard/retention'],
        ];

        foreach ($cases as [$email, $dashboard]) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)->get('/home')->assertRedirect($dashboard);
            $this->actingAs($user)->get($dashboard)->assertOk();
        }
    }

    public function test_a_role_cannot_open_another_roles_dashboard(): void
    {
        $vendor = User::where('email', 'vendor@example.test')->firstOrFail();

        $this->actingAs($vendor)->get('/dashboard/owner')->assertForbidden();
        $this->actingAs($vendor)->get('/dashboard/closer')->assertForbidden();
        $this->actingAs($vendor)->get('/dashboard/retention')->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard/owner')->assertRedirect('/login');
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_seeders_create_all_five_roles_and_six_test_users(): void
    {
        $this->assertEquals(6, User::count());
        $this->assertTrue(User::where('email', 'owner@example.test')->first()->hasRole('Owner'));
        $this->assertTrue(User::where('email', 'agent2@example.test')->first()->hasRole('LOA'));
    }
}
