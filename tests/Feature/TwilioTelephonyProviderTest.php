<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\Transfer;
use App\Models\Vendor;
use App\Services\Telephony\NullTelephonyProvider;
use App\Services\Telephony\TelephonyProviderInterface;
use App\Services\Telephony\TwilioTelephonyProvider;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class TwilioTelephonyProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);

        config(['telephony.provider' => 'twilio']);
        config(['telephony.twilio.account_sid' => 'ACtest123']);
        config(['telephony.twilio.auth_token' => 'test-token']);
        config(['telephony.twilio.phone_number' => '+15550001111']);
        config(['telephony.shared_did' => '+15550001111']);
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
            'agent_id' => $agent->id,
            'shared_did' => '+15550001111',
            'status' => 'reserved',
            'reserved_at' => now(),
        ]);
    }

    public function test_bridge_dials_agent_via_twilio_calls_api(): void
    {
        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'CAagent123', 'status' => 'queued'], 201),
        ]);

        $transfer = $this->makeTransfer();

        $result = app(TwilioTelephonyProvider::class)->bridgeWarmTransfer($transfer);

        $this->assertEquals('CAagent123', $result['external_call_id']);
        $this->assertEquals('CAagent123', $transfer->fresh()->external_call_id);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/2010-04-01/Accounts/ACtest123/Calls.json')
                && $request->header('Authorization')[0] === 'Basic '.base64_encode('ACtest123:test-token')
                && $request->data()['To'] === '+15551230001'
                && $request->data()['From'] === '+15550001111'
                && str_contains($request->data()['Url'], 'agent-leg')
                && str_contains($request->data()['StatusCallback'], 'status-callback');
        });
    }

    public function test_bridge_throws_when_twilio_not_configured(): void
    {
        config(['telephony.twilio.account_sid' => null]);
        config(['telephony.twilio.auth_token' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/not configured/');

        app(TwilioTelephonyProvider::class)->bridgeWarmTransfer($this->makeTransfer());
    }

    public function test_bridge_throws_when_agent_has_no_phone(): void
    {
        $transfer = $this->makeTransfer();
        $transfer->agent->user->update(['phone' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/no phone number/');

        app(TwilioTelephonyProvider::class)->bridgeWarmTransfer($transfer);
    }

    public function test_cancel_transfer_posts_completed_to_twilio(): void
    {
        Http::fake([
            'api.twilio.com/*' => Http::response([], 200),
        ]);

        $transfer = $this->makeTransfer();
        $transfer->update(['external_call_id' => 'CAagent123']);

        $this->assertTrue(app(TwilioTelephonyProvider::class)->cancelTransfer($transfer, 'No answer'));

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/Calls/CAagent123.json')
                && $request->data()['Status'] === 'completed';
        });
    }

    public function test_get_call_status_reads_twilio(): void
    {
        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'CAagent123', 'status' => 'in-progress'], 200),
        ]);

        $transfer = $this->makeTransfer();
        $transfer->update(['external_call_id' => 'CAagent123']);

        $this->assertEquals('in-progress', app(TwilioTelephonyProvider::class)->getCallStatus($transfer));
    }

    public function test_container_resolves_provider_from_config(): void
    {
        $this->assertInstanceOf(TwilioTelephonyProvider::class, app(TelephonyProviderInterface::class));

        config(['telephony.provider' => 'null']);

        $this->assertInstanceOf(NullTelephonyProvider::class, app(TelephonyProviderInterface::class));
    }

    public function test_twilio_supports_dialer_bridge(): void
    {
        $this->assertTrue(app(TwilioTelephonyProvider::class)->supportsDialerBridge());
        $this->assertFalse(app(NullTelephonyProvider::class)->supportsDialerBridge());
    }

    public function test_request_signature_validation(): void
    {
        $provider = app(TwilioTelephonyProvider::class);
        $params = ['CallSid' => 'CA123', 'From' => '+15551230003', 'To' => '+15550001111'];

        $data = 'http://localhost/twilio/webhooks/voice';
        $sorted = $params;
        ksort($sorted);

        foreach ($sorted as $key => $value) {
            $data .= $key.$value;
        }

        $signature = base64_encode(hash_hmac('sha1', $data, 'test-token', true));

        $valid = Request::create('http://localhost/twilio/webhooks/voice', 'POST', $params, [], [], ['HTTP_X_TWILIO_SIGNATURE' => $signature]);

        $this->assertTrue($provider->isValidRequest($valid));

        $invalid = Request::create('http://localhost/twilio/webhooks/voice', 'POST', $params, [], [], ['HTTP_X_TWILIO_SIGNATURE' => 'bad-signature']);

        $this->assertFalse($provider->isValidRequest($invalid));

        $missing = Request::create('http://localhost/twilio/webhooks/voice', 'POST', $params);

        $this->assertFalse($provider->isValidRequest($missing));
    }
}
