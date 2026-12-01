<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    public function test_login_page_uses_adminlte_guest_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('login-box')
            ->assertSee('login-logo')
            ->assertSee('btn-gold')
            ->assertSee('The Gold')
            ->assertDontSee('app-wrapper')
            ->assertDontSee('app-sidebar');
    }

    public function test_password_reset_page_uses_adminlte_guest_layout(): void
    {
        $this->get('/password/reset')
            ->assertOk()
            ->assertSee('login-box')
            ->assertSee('login-logo');
    }

    public function test_password_confirm_page_uses_adminlte_guest_layout(): void
    {
        $owner = User::where('email', 'owner@example.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/password/confirm')
            ->assertOk()
            ->assertSee('login-box');
    }

    public function test_root_redirects_guests_to_login_and_users_to_home(): void
    {
        $this->get('/')->assertRedirect('/login');

        $owner = User::where('email', 'owner@example.test')->firstOrFail();

        $this->actingAs($owner)->get('/')->assertRedirect('/home');
    }

    public function test_root_redirects_logged_in_vendor_to_home(): void
    {
        $vendor = User::where('email', 'vendor@example.test')->firstOrFail();

        $this->actingAs($vendor)->get('/')->assertRedirect('/home');
    }
}
