<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Models\Vendor;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TwilioWebhookTest extends TestCase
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

        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'CAagent123', 'status' => 'queued'], 201),
        ]);
    }

    private function agent(string $email = 'agent1@example.test'): Agent
    {
        return Agent::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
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
            'status' => 'new',
        ]);
    }

    private function makeTransfer(Agent $agent, string $status = 'reserved', ?Lead $lead = null): Transfer
    {
        $lead ??= $this->makeLead();

        return Transfer::create([
            'lead_id' => $lead->id,
            'vendor_id' => $lead->vendor_id,
            'agent_id' => $agent->id,
            'shared_did' => '+15550001111',
            'status' => $status,
            'reserved_at' => now(),
        ]);
    }

    /** Post to a Twilio webhook with a valid X-Twilio-Signature. */
    private function signedPost(string $url, array $params): TestResponse
    {
        $data = $url;
        $sorted = $params;
        ksort($sorted);

        foreach ($sorted as $key => $value) {
            $data .= $key.$value;
        }

        $signature = base64_encode(hash_hmac('sha1', $data, 'test-token', true));

        return $this->post($url, $params, ['X-Twilio-Signature' => $signature]);
    }

    public function test_inbound_call_bridges_free_agent_into_conference(): void
    {
        $agent = $this->agent();
        $transfer = $this->makeTransfer($agent);

        $response = $this->signedPost(url('/twilio/webhooks/voice'), [
            'CallSid' => 'CAvendor1',
            'From' => '+15551230003',
            'To' => '+15550001111',
            'CallStatus' => 'ringing',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('text/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<Conference>transfer-'.$transfer->id.'</Conference>', false);

        $this->assertEquals('ringing', $transfer->fresh()->status);
        $this->assertEquals('CAagent123', $transfer->fresh()->external_call_id);
        $this->assertEquals('On Call', $agent->fresh()->status);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/Calls.json')
                && $request->data()['To'] === '+15551230001';
        });
    }

    public function test_inbound_call_holds_and_queues_when_agent_busy(): void
    {
        $agent = $this->agent();
        $agent->update(['status' => 'On Call']);

        $transfer = $this->makeTransfer($agent);

        $response = $this->signedPost(url('/twilio/webhooks/voice'), [
            'CallSid' => 'CAvendor2',
            'From' => '+15551230003',
            'To' => '+15550001111',
            'CallStatus' => 'ringing',
        ]);

        $response->assertOk();
        $response->assertSee('<Redirect', false);
        $response->assertDontSee('<Conference>', false);

        $this->assertEquals('reserved', $transfer->fresh()->status);

        $entry = QueueEntry::where('transfer_id', $transfer->id)->first();
        $this->assertNotNull($entry);
        $this->assertEquals('waiting', $entry->status);
        $this->assertEquals(1, $entry->position);

        // No agent leg was dialled while the agent is busy.
        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/Calls.json');
        });
    }

    public function test_agent_leg_returns_conference_twiml(): void
    {
        $transfer = $this->makeTransfer($this->agent(), 'ringing');

        $response = $this->signedPost(url('/twilio/webhooks/agent-leg/'.$transfer->id), [
            'CallSid' => 'CAagent123',
            'CallStatus' => 'in-progress',
        ]);

        $response->assertOk();
        $response->assertSee('<Conference>transfer-'.$transfer->id.'</Conference>', false);
    }

    public function test_status_callback_completed_closes_transfer_and_logs_call(): void
    {
        $agent = $this->agent();
        $agent->update(['status' => 'On Call']);
        $transfer = $this->makeTransfer($agent, 'joined');
        $transfer->update(['external_call_id' => 'CAagent123']);

        CallLog::create([
            'transfer_id' => $transfer->id,
            'vendor_id' => $transfer->vendor_id,
            'agent_id' => $agent->id,
            'direction' => 'inbound',
            'status' => 'joined',
            'transfer_type' => 'direct',
            'started_at' => now()->subMinutes(2),
        ]);

        $url = url('/twilio/webhooks/status-callback/'.$transfer->id.'/agent');

        $response = $this->signedPost($url, [
            'CallSid' => 'CAagent123',
            'CallStatus' => 'completed',
            'CallDuration' => '90',
        ]);

        $response->assertOk();
        $this->assertEquals('disconnected', $transfer->fresh()->status);
        $this->assertNotNull($transfer->fresh()->ended_at);
        $this->assertEquals('Available', $agent->fresh()->status);

        $log = CallLog::where('transfer_id', $transfer->id)->firstOrFail();
        $this->assertEquals('disconnected', $log->status);
        $this->assertEquals(90, $log->duration_seconds);
        $this->assertEquals('CAagent123', $log->provider_call_id);
    }

    public function test_status_callback_promotes_next_queued_transfer_fifo(): void
    {
        $agent = $this->agent();
        $agent->update(['status' => 'On Call']);

        $live = $this->makeTransfer($agent, 'joined');
        $live->update(['external_call_id' => 'CAlive']);

        $queued = $this->makeTransfer($agent, 'reserved');
        QueueEntry::create([
            'transfer_id' => $queued->id,
            'agent_id' => $agent->id,
            'position' => 1,
            'status' => 'waiting',
            'enqueued_at' => now(),
            'expires_at' => now()->addMinutes(5),
        ]);

        $url = url('/twilio/webhooks/status-callback/'.$live->id.'/agent');

        $response = $this->signedPost($url, [
            'CallSid' => 'CAlive',
            'CallStatus' => 'completed',
            'CallDuration' => '45',
        ]);

        $response->assertOk();
        $this->assertEquals('disconnected', $live->fresh()->status);
        $this->assertEquals('ringing', $queued->fresh()->status);
        $this->assertEquals('ringing', QueueEntry::where('transfer_id', $queued->id)->first()->status);
        $this->assertEquals('On Call', $agent->fresh()->status);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/Calls.json')
                && $request->data()['To'] === '+15551230001';
        });
    }

    public function test_webhook_rejects_bad_signature(): void
    {
        $response = $this->post(url('/twilio/webhooks/voice'), [
            'CallSid' => 'CAvendor9',
            'From' => '+15551230003',
            'To' => '+15550001111',
        ], ['X-Twilio-Signature' => 'bad-signature']);

        $response->assertForbidden();
    }

    public function test_inbound_call_with_no_pending_transfer_is_turned_away(): void
    {
        $response = $this->signedPost(url('/twilio/webhooks/voice'), [
            'CallSid' => 'CAvendor9',
            'From' => '+15551230003',
            'To' => '+15550001111',
            'CallStatus' => 'ringing',
        ]);

        $response->assertOk();
        $response->assertSee('no pending transfer', false);
    }
}
