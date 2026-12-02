<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Telephony\NullTelephonyProvider;
use App\Services\Telephony\TelephonyProviderInterface;
use App\Services\Telephony\VicidialConfig;
use App\Services\Telephony\VicidialTelephonyProvider;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class VicidialTelephonyProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);

        config(['telephony.provider' => 'vicidial']);
        config(['telephony.vicidial.base_url' => 'https://dialer.example.test']);
        config(['telephony.vicidial.api_user' => 'apiuser']);
        config(['telephony.vicidial.api_pass' => 'api-pass']);
        config(['telephony.vicidial.closer_ingroup' => 'CLOSERS']);
    }

    private function vendorUser(): User
    {
        return User::where('email', 'vendor@example.test')->firstOrFail();
    }

    private function makeTransfer(?string $agentPhone = '+15551230001'): Transfer
    {
        $vendor = Vendor::where('name', 'Vendor A')->firstOrFail();
        $agent = Agent::whereHas('user', fn ($q) => $q->where('email', 'agent1@example.test'))->firstOrFail();

        if ($agentPhone !== null) {
            $agent->user->update(['phone' => $agentPhone]);
        }

        $lead = Lead::create([
            'client_name' => 'Test Client',
            'callback_number' => '+15551239999',
            'state' => 'TX',
            'coverage_amount' => 250000,
            'vendor_id' => $vendor->id,
            'status' => 'new',
        ]);

        return Transfer::create([
            'lead_id' => $lead->id,
            'vendor_id' => $vendor->id,
            'vendor_user_id' => $this->vendorUser()->id,
            'agent_id' => $agent->id,
            'status' => 'reserved',
            'reserved_at' => now(),
        ]);
    }

    /** The fronter is on a live call; the transfer itself succeeds. */
    private function fakeVicidial(string $agentStatsBody = 'SUCCESS: agent_stats - vendor1|INCALL|5|120|0|0'): void
    {
        Http::fake([
            '*agc/api.php*' => Http::response('SUCCESS: transfer_conference function', 200),
            '*non_agent_api.php*' => Http::response($agentStatsBody, 200),
        ]);
    }

    public function test_bridge_transfers_live_call_via_transfer_conference(): void
    {
        $this->fakeVicidial();

        $transfer = $this->makeTransfer();

        $result = app(VicidialTelephonyProvider::class)->bridgeWarmTransfer($transfer);

        $this->assertStringStartsWith('vicidial-'.$transfer->id.'-', $result['external_call_id']);
        $this->assertEquals($result['external_call_id'], $transfer->fresh()->external_call_id);

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), 'dialer.example.test/agc/api.php')
                && $request->data()['function'] === 'transfer_conference'
                && $request->data()['value'] === 'LOCAL_CLOSER'
                && $request->data()['agent_user'] === 'vendor1'
                && $request->data()['phone_number'] === '+15551230001'
                && $request->data()['ingroup'] === 'CLOSERS'
                && $request->data()['user'] === 'apiuser'
                && $request->data()['source'] === 'gold-standard-crm';
        });
    }

    public function test_bridge_throws_when_vicidial_not_configured(): void
    {
        config(['telephony.vicidial.base_url' => null]);
        config(['telephony.vicidial.api_user' => null]);
        config(['telephony.vicidial.api_pass' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/not configured/');

        app(VicidialTelephonyProvider::class)->bridgeWarmTransfer($this->makeTransfer());
    }

    public function test_bridge_throws_when_fronter_has_no_vicidial_login(): void
    {
        $this->fakeVicidial();

        $transfer = $this->makeTransfer();
        $this->vendorUser()->update(['vicidial_user' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/no VICIdial login/');

        app(VicidialTelephonyProvider::class)->bridgeWarmTransfer($transfer);
    }

    public function test_bridge_throws_when_fronter_is_not_on_a_live_call(): void
    {
        $this->fakeVicidial('SUCCESS: agent_stats - vendor1|READY|0|0|0|0');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/not on a live call/');

        app(VicidialTelephonyProvider::class)->bridgeWarmTransfer($this->makeTransfer());
    }

    public function test_bridge_throws_when_agent_has_no_phone(): void
    {
        $this->fakeVicidial();

        $transfer = $this->makeTransfer();
        $transfer->agent->user->update(['phone' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/no phone number/');

        app(VicidialTelephonyProvider::class)->bridgeWarmTransfer($transfer);
    }

    public function test_bridge_throws_when_api_rejects_the_transfer(): void
    {
        Http::fake([
            '*agc/api.php*' => Http::response('ERROR: agent is not logged in', 200),
            '*non_agent_api.php*' => Http::response('SUCCESS: agent_stats - vendor1|INCALL|5|120|0|0', 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/could not transfer/');

        app(VicidialTelephonyProvider::class)->bridgeWarmTransfer($this->makeTransfer());
    }

    public function test_cancel_transfer_hangs_up_the_fronter_call(): void
    {
        Http::fake([
            '*agc/api.php*' => Http::response('SUCCESS: external_hangup function', 200),
        ]);

        $transfer = $this->makeTransfer();

        $this->assertTrue(app(VicidialTelephonyProvider::class)->cancelTransfer($transfer, 'No answer'));

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), 'dialer.example.test/agc/api.php')
                && $request->data()['function'] === 'external_hangup'
                && $request->data()['agent_user'] === 'vendor1';
        });
    }

    public function test_cancel_returns_false_when_vicidial_not_configured(): void
    {
        config(['telephony.vicidial.base_url' => null]);

        $this->assertFalse(app(VicidialTelephonyProvider::class)->cancelTransfer($this->makeTransfer(), 'No answer'));
    }

    public function test_get_call_status_reports_joined_when_closer_is_on_a_call(): void
    {
        Http::fake([
            '*non_agent_api.php*' => Http::response('SUCCESS: agent_stats - agent1|INCALL|5|120|0|0', 200),
        ]);

        $transfer = $this->makeTransfer();
        $transfer->update(['status' => 'ringing']);

        $this->assertEquals('joined', app(VicidialTelephonyProvider::class)->getCallStatus($transfer));
    }

    public function test_get_call_status_reports_disconnected_when_connected_call_ended(): void
    {
        Http::fake([
            '*non_agent_api.php*' => Http::response('SUCCESS: agent_stats - agent1|READY|5|120|0|0', 200),
        ]);

        $transfer = $this->makeTransfer();
        $transfer->update(['status' => 'joined']);

        $this->assertEquals('disconnected', app(VicidialTelephonyProvider::class)->getCallStatus($transfer));
    }

    public function test_get_call_status_keeps_ringing_when_agent_has_not_answered_yet(): void
    {
        Http::fake([
            '*non_agent_api.php*' => Http::response('SUCCESS: agent_stats - agent1|READY|0|0|0|0', 200),
        ]);

        $transfer = $this->makeTransfer();
        $transfer->update(['status' => 'ringing']);

        $this->assertEquals('ringing', app(VicidialTelephonyProvider::class)->getCallStatus($transfer));
    }

    public function test_get_call_status_falls_back_to_stored_status_on_api_failure(): void
    {
        Http::fake([
            '*non_agent_api.php*' => Http::response('ERROR: bad user', 401),
        ]);

        $transfer = $this->makeTransfer();
        $transfer->update(['status' => 'ringing']);

        $this->assertEquals('ringing', app(VicidialTelephonyProvider::class)->getCallStatus($transfer));
    }

    public function test_container_resolves_provider_from_config(): void
    {
        $this->assertInstanceOf(VicidialTelephonyProvider::class, app(TelephonyProviderInterface::class));

        config(['telephony.provider' => 'null']);

        $this->assertInstanceOf(NullTelephonyProvider::class, app(TelephonyProviderInterface::class));
    }

    public function test_vicidial_supports_dialer_bridge(): void
    {
        $this->assertTrue(app(VicidialTelephonyProvider::class)->supportsDialerBridge());
        $this->assertFalse(app(NullTelephonyProvider::class)->supportsDialerBridge());
    }

    public function test_connection_verifies_server_version(): void
    {
        Http::fake([
            '*non_agent_api.php*' => Http::response('VERSION: 2.0.5-2|BUILD: 90116-1229', 200),
        ]);

        $this->assertTrue(VicidialConfig::testConnection());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'dialer.example.test/vicidial/non_agent_api.php')
                && $request->data()['function'] === 'version';
        });
    }

    public function test_connection_fails_with_bad_credentials(): void
    {
        Http::fake([
            '*non_agent_api.php*' => Http::response('ERROR: Authentication failed', 401),
        ]);

        $this->assertFalse(VicidialConfig::testConnection());
    }
}
