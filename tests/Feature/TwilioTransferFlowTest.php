<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * End-to-end desk flow with Twilio live: Transfer Now dials the agent
 * immediately, a failed dial releases the reservation, queued transfers
 * wait for promotion, and demo mode still dials nothing. All Twilio
 * calls are faked — no real call is ever placed.
 */
class TwilioTransferFlowTest extends TestCase
{
    use RefreshDatabase;

    /** Mutable Twilio stub: tests flip the status to simulate a rejection. */
    protected int $twilioStatus = 201;

    protected array $twilioBody = ['sid' => 'CAagent123', 'status' => 'queued'];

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

        config(['telephony.onetime_secret.username' => 'test@example.test']);
        config(['telephony.onetime_secret.api_token' => 'test-token']);
        config(['telephony.onetime_secret.region' => 'eu']);
        config(['telephony.onetime_secret.ttl_seconds' => 3600]);

        // One closure stub for both APIs: Http::fake() merges stubs and
        // the first match wins, so a second fake() call cannot override
        // the Twilio response — tests flip $twilioStatus instead.
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'api.twilio.com')) {
                return Http::response($this->twilioBody, $this->twilioStatus);
            }

            if (str_contains($request->url(), 'onetimesecret.com')) {
                return Http::response([
                    'record' => [
                        'secret' => ['identifier' => 'secret-1'],
                        'receipt' => ['identifier' => 'receipt-1'],
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });
    }

    private function vendor(): User
    {
        return User::where('email', 'vendor@example.test')->firstOrFail();
    }

    private function agent(string $email = 'agent1@example.test'): Agent
    {
        $agent = Agent::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
        $agent->user->update(['phone' => '+15551230001']);

        return $agent;
    }

    private function makeLead(): Lead
    {
        $vendor = Vendor::where('name', 'Vendor A')->firstOrFail();

        return Lead::create([
            'client_name' => 'Test Client',
            'callback_number' => '+15551239999',
            'state' => 'TX',
            'coverage_amount' => 250000,
            'vendor_id' => $vendor->id,
            'vendor_user_id' => $this->vendor()->id,
            'status' => 'new',
        ]);
    }

    public function test_transfer_now_dials_agent_immediately_when_twilio_is_live(): void
    {
        $agent = $this->agent();
        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $agent->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('success');

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();
        $this->assertEquals('ringing', $transfer->status);
        $this->assertEquals('CAagent123', $transfer->external_call_id);
        $this->assertEquals('On Call', $agent->fresh()->status);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/Calls.json')
                && $request->data()['To'] === '+15551230001'
                && $request->data()['From'] === '+15550001111';
        });
    }

    public function test_transfer_now_releases_reservation_when_dial_fails(): void
    {
        $this->twilioStatus = 400;
        $this->twilioBody = ['message' => 'Invalid To number'];

        $agent = $this->agent();
        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $agent->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('error');

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();
        $this->assertEquals('failed', $transfer->status);
        $this->assertNotEmpty($transfer->failure_reason);
        $this->assertEquals('Available', $agent->fresh()->status);
    }

    public function test_queued_transfer_is_not_dialled_at_store_time(): void
    {
        $agent = $this->agent();
        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $agent->id,
            'action' => 'queue',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('success');

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();
        $this->assertEquals('reserved', $transfer->status);
        $this->assertNotNull(QueueEntry::where('transfer_id', $transfer->id)->where('status', 'waiting')->first());

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/Calls.json');
        });
    }

    public function test_demo_mode_direct_transfer_stays_reserved_and_dials_nothing(): void
    {
        config(['telephony.provider' => 'null']);

        $agent = $this->agent();
        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $agent->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('success');

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();
        $this->assertEquals('reserved', $transfer->status);

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/Calls.json');
        });
    }
}
