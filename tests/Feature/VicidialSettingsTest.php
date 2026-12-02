<?php

namespace Tests\Feature;

use App\Models\OwnerSetting;
use App\Models\User;
use App\Services\Telephony\VicidialConfig;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VicidialSettingsTest extends TestCase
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

    public function test_owner_can_open_settings_page_and_sees_vicidial_card(): void
    {
        $response = $this->actingAs($this->owner())->get('/admin/settings');

        $response->assertOk();
        $response->assertSee('VICIdial');
        $response->assertSee('vicidial_base_url', false);
    }

    public function test_vendor_cannot_open_settings_page(): void
    {
        $this->actingAs($this->vendor())->get('/admin/settings')->assertForbidden();
        $this->actingAs($this->vendor())->put('/admin/settings', [])->assertForbidden();
    }

    public function test_owner_can_save_vicidial_settings_and_password_is_encrypted_in_database(): void
    {
        $response = $this->actingAs($this->owner())->put('/admin/settings', [
            'vicidial_base_url' => 'https://dialer.example.test',
            'vicidial_api_user' => 'apiuser',
            'vicidial_api_pass' => 'secret-pass',
            'vicidial_closer_ingroup' => 'CLOSERS',
            'telephony_provider' => 'vicidial',
        ]);

        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('success');

        $this->assertEquals('https://dialer.example.test', OwnerSetting::get('vicidial.base_url'));
        $this->assertEquals('apiuser', OwnerSetting::get('vicidial.api_user'));
        $this->assertEquals('secret-pass', OwnerSetting::get('vicidial.api_pass'));
        $this->assertEquals('CLOSERS', OwnerSetting::get('vicidial.closer_ingroup'));
        $this->assertEquals('vicidial', OwnerSetting::get('telephony_provider'));

        // The raw stored value must not be the plaintext password.
        $raw = DB::table('owner_settings')->where('key', 'vicidial.api_pass')->value('value');
        $this->assertNotEmpty($raw);
        $this->assertNotEquals('secret-pass', $raw);
    }

    public function test_blank_password_keeps_the_saved_password(): void
    {
        OwnerSetting::set('vicidial.api_pass', 'original-pass');

        $this->actingAs($this->owner())->put('/admin/settings', [
            'vicidial_base_url' => 'https://dialer.example.test',
            'vicidial_api_user' => 'apiuser',
            'vicidial_api_pass' => '',
            'vicidial_closer_ingroup' => 'CLOSERS',
            'telephony_provider' => 'vicidial',
        ])->assertRedirect('/admin/settings');

        $this->assertEquals('original-pass', OwnerSetting::get('vicidial.api_pass'));
    }

    public function test_invalid_provider_is_rejected(): void
    {
        $this->actingAs($this->owner())->put('/admin/settings', [
            'telephony_provider' => 'twilio',
        ])->assertSessionHasErrors('telephony_provider');
    }

    public function test_resolver_falls_back_to_env_when_nothing_is_saved(): void
    {
        config(['telephony.vicidial.base_url' => 'https://dialer.example.test']);
        config(['telephony.vicidial.api_user' => 'env-apiuser']);
        config(['telephony.vicidial.api_pass' => 'env-pass']);
        config(['telephony.vicidial.closer_ingroup' => 'CLOSERS']);

        $resolved = VicidialConfig::resolve();

        $this->assertEquals('https://dialer.example.test', $resolved['base_url']);
        $this->assertEquals('env-apiuser', $resolved['api_user']);
        $this->assertEquals('env-pass', $resolved['api_pass']);
        $this->assertEquals('https://dialer.example.test/agc/api.php', VicidialConfig::agentApiUrl());
        $this->assertEquals('https://dialer.example.test/vicidial/non_agent_api.php', VicidialConfig::nonAgentApiUrl());
    }

    public function test_saved_settings_override_env_values(): void
    {
        config(['telephony.vicidial.base_url' => 'https://env-dialer.example.test']);
        config(['telephony.vicidial.api_user' => 'env-apiuser']);

        OwnerSetting::set('vicidial.base_url', 'https://db-dialer.example.test');
        OwnerSetting::set('vicidial.api_user', 'db-apiuser');

        $resolved = VicidialConfig::resolve();

        $this->assertEquals('https://db-dialer.example.test', $resolved['base_url']);
        $this->assertEquals('db-apiuser', $resolved['api_user']);
    }

    public function test_test_connection_succeeds_with_valid_credentials(): void
    {
        OwnerSetting::set('vicidial.base_url', 'https://dialer.example.test');
        OwnerSetting::set('vicidial.api_user', 'apiuser');
        OwnerSetting::set('vicidial.api_pass', 'valid-pass');

        Http::fake([
            '*non_agent_api.php*' => Http::response('VERSION: 2.0.5-2|BUILD: 90116-1229', 200),
        ]);

        $response = $this->actingAs($this->owner())->post('/admin/settings/test-vicidial');

        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('success');
    }

    public function test_test_connection_fails_with_bad_credentials(): void
    {
        OwnerSetting::set('vicidial.base_url', 'https://dialer.example.test');
        OwnerSetting::set('vicidial.api_user', 'apiuser');
        OwnerSetting::set('vicidial.api_pass', 'bad-pass');

        Http::fake([
            '*non_agent_api.php*' => Http::response('ERROR: Authentication failed', 401),
        ]);

        $response = $this->actingAs($this->owner())->post('/admin/settings/test-vicidial');

        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('error');
    }

    public function test_test_connection_requires_credentials(): void
    {
        config(['telephony.vicidial.base_url' => null]);
        config(['telephony.vicidial.api_user' => null]);
        config(['telephony.vicidial.api_pass' => null]);

        $response = $this->actingAs($this->owner())->post('/admin/settings/test-vicidial');

        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('error');
    }

    public function test_test_connection_shows_ssl_hint_instead_of_crashing(): void
    {
        OwnerSetting::set('vicidial.base_url', 'https://dialer.example.test');
        OwnerSetting::set('vicidial.api_user', 'apiuser');
        OwnerSetting::set('vicidial.api_pass', 'valid-pass');

        Http::fake(fn ($request) => throw new ConnectionException('cURL error 60: SSL certificate problem: self signed certificate in certificate chain'));

        $response = $this->actingAs($this->owner())->post('/admin/settings/test-vicidial');

        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('error', 'VICIdial connection failed: this server could not verify the SSL certificate (cURL error 60). Install a CA bundle (cacert.pem) in PHP and set curl.cainfo in php.ini, then try again.');
        $this->assertStringContainsString('SSL certificate', VicidialConfig::$lastError ?? '');
    }
}
