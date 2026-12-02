<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\OneTimeSecretRecord;
use App\Models\OwnerSetting;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransferDeskTest extends TestCase
{
    use RefreshDatabase;

    protected int $secretCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);

        config(['telephony.onetime_secret.username' => 'test@example.test']);
        config(['telephony.onetime_secret.api_token' => 'test-token']);
        config(['telephony.onetime_secret.region' => 'eu']);
        config(['telephony.onetime_secret.ttl_seconds' => 3600]);

        // Each conceal call returns a distinct secret + receipt, like the
        // real API would: two transfers must never share a secret.
        Http::fake([
            'eu.onetimesecret.com/api/v2/secret/conceal' => function () {
                $this->secretCounter++;

                return Http::response([
                    'record' => [
                        'secret' => ['identifier' => 'secret-'.$this->secretCounter],
                        'receipt' => ['identifier' => 'receipt-'.$this->secretCounter],
                    ],
                ], 200);
            },
        ]);
    }

    private function vendor(): User
    {
        return User::where('email', 'vendor@example.test')->firstOrFail();
    }

    private function agentUser(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function agent(string $email = 'agent1@example.test'): Agent
    {
        return Agent::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
    }

    private function makeLead(string $name = 'Test Client'): Lead
    {
        $vendor = Vendor::where('name', 'Vendor A')->firstOrFail();

        return Lead::create([
            'client_name' => $name,
            'callback_number' => '+15551239999',
            'state' => 'TX',
            'coverage_amount' => 250000,
            'vendor_id' => $vendor->id,
            'vendor_user_id' => $this->vendor()->id,
            'status' => 'new',
        ]);
    }

    public function test_vendor_can_open_desk_and_sees_agent_availability(): void
    {
        $response = $this->actingAs($this->vendor())->get('/transfers/desk');

        $response->assertOk();
        $response->assertSee('Transfer Now');
        $response->assertSee('Agent One');
        $response->assertSee('Available');
    }

    public function test_agent_cannot_open_vendor_desk(): void
    {
        $this->actingAs($this->agentUser('agent1@example.test'))
            ->get('/transfers/desk')
            ->assertForbidden();
    }

    public function test_vendor_creates_direct_transfer_with_fresh_secret(): void
    {
        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $this->agent()->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('success');
        $response->assertSessionHas('secret_url', 'https://eu.onetimesecret.com/secret/secret-1');

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();
        // Transfer Now dials immediately (demo provider simulates the
        // call), so the transfer is ringing, not merely reserved.
        $this->assertEquals('ringing', $transfer->status);

        // Metadata only: the receipt identifier is stored, never the
        // secret value or URL.
        $record = OneTimeSecretRecord::where('transfer_id', $transfer->id)->firstOrFail();
        $this->assertEquals('receipt-1', $record->provider_ref);
        $this->assertNotNull($record->expires_at);

        $log = CallLog::where('transfer_id', $transfer->id)->firstOrFail();
        $this->assertEquals('direct', $log->transfer_type);
        $this->assertEquals('ringing', $log->status);
        $this->assertEquals('receipt-1', $log->onetime_secret_receipt);
    }

    public function test_two_transfers_get_different_secrets(): void
    {
        $lead1 = $this->makeLead('Client One');
        $lead2 = $this->makeLead('Client Two');

        $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead1->id,
            'agent_id' => $this->agent('agent1@example.test')->id,
            'action' => 'transfer_now',
        ]);

        $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead2->id,
            'agent_id' => $this->agent('agent2@example.test')->id,
            'action' => 'transfer_now',
        ]);

        $receipts = OneTimeSecretRecord::pluck('provider_ref')->all();

        $this->assertCount(2, $receipts);
        $this->assertEquals(['receipt-1', 'receipt-2'], $receipts);
        $this->assertNotEquals($receipts[0], $receipts[1]);
    }

    public function test_transfer_now_rejected_when_agent_busy(): void
    {
        $this->agent()->update(['status' => 'On Call']);

        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $this->agent()->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('transfers', ['lead_id' => $lead->id]);
        $this->assertDatabaseMissing('one_time_secret_records', []);
    }

    public function test_add_to_queue_creates_fifo_entries(): void
    {
        $this->agent()->update(['status' => 'On Call']);

        $lead1 = $this->makeLead('Client One');
        $lead2 = $this->makeLead('Client Two');

        $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead1->id,
            'agent_id' => $this->agent()->id,
            'action' => 'queue',
        ])->assertRedirect('/transfers/desk');

        $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead2->id,
            'agent_id' => $this->agent()->id,
            'action' => 'queue',
        ])->assertRedirect('/transfers/desk');

        $entries = QueueEntry::where('agent_id', $this->agent()->id)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->get();

        $this->assertCount(2, $entries);
        $this->assertEquals([1, 2], $entries->pluck('position')->all());

        $queuedLog = CallLog::where('transfer_type', 'queued')->firstOrFail();
        $this->assertEquals('queued', $queuedLog->transfer_type);
    }

    public function test_queue_full_is_rejected(): void
    {
        $this->agent()->update(['status' => 'On Call', 'queue_capacity' => 1]);

        $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $this->makeLead('Client One')->id,
            'agent_id' => $this->agent()->id,
            'action' => 'queue',
        ])->assertRedirect('/transfers/desk');

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $this->makeLead('Client Two')->id,
            'agent_id' => $this->agent()->id,
            'action' => 'queue',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('error');
        $this->assertEquals(1, QueueEntry::where('agent_id', $this->agent()->id)->where('status', 'waiting')->count());
    }

    public function test_agent_workstation_shows_queue_and_screen_pop(): void
    {
        $agent = $this->agent();
        $lead = $this->makeLead('Screenpop Client');

        $live = Transfer::create([
            'lead_id' => $lead->id,
            'vendor_id' => $lead->vendor_id,
            'agent_id' => $agent->id,
            'shared_did' => '+15550001111',
            'status' => 'joined',
            'reserved_at' => now(),
        ]);

        QueueEntry::create([
            'transfer_id' => $live->id,
            'agent_id' => $agent->id,
            'position' => 1,
            'status' => 'waiting',
            'enqueued_at' => now(),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->actingAs($this->agentUser('agent1@example.test'))->get('/transfers/workstation');

        $response->assertOk();
        $response->assertSee('Screenpop Client');
        $response->assertSee('Incoming call');
    }

    public function test_transfer_without_onetime_secret_config_still_works(): void
    {
        config(['telephony.onetime_secret.username' => null]);
        config(['telephony.onetime_secret.api_token' => null]);

        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $this->agent()->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('transfers', ['lead_id' => $lead->id, 'status' => 'ringing']);
        $this->assertDatabaseMissing('one_time_secret_records', []);
    }

    public function test_vendor_creates_direct_transfer_via_vicidial(): void
    {
        OwnerSetting::set('telephony_provider', 'vicidial');
        config(['telephony.vicidial.base_url' => 'https://dialer.example.test']);
        config(['telephony.vicidial.api_user' => 'apiuser']);
        config(['telephony.vicidial.api_pass' => 'api-pass']);
        config(['telephony.vicidial.closer_ingroup' => 'CLOSERS']);

        Http::fake([
            'eu.onetimesecret.com/api/v2/secret/conceal' => Http::response([
                'record' => [
                    'secret' => ['identifier' => 'secret-1'],
                    'receipt' => ['identifier' => 'receipt-1'],
                ],
            ], 200),
            '*agc/api.php*' => Http::response('SUCCESS: transfer_conference function', 200),
            '*non_agent_api.php*' => Http::response('SUCCESS: agent_stats - vendor1|INCALL|5|120|0|0', 200),
        ]);

        $lead = $this->makeLead();

        $response = $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $this->agent()->id,
            'action' => 'transfer_now',
        ]);

        $response->assertRedirect('/transfers/desk');
        $response->assertSessionHas('success');

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();
        $this->assertEquals('ringing', $transfer->status);
        $this->assertStringStartsWith('vicidial-'.$transfer->id.'-', $transfer->external_call_id);
        $this->assertEquals($this->vendor()->id, $transfer->vendor_user_id);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'dialer.example.test/agc/api.php')
                && $request->data()['function'] === 'transfer_conference'
                && $request->data()['value'] === 'LOCAL_CLOSER'
                && $request->data()['agent_user'] === 'vendor1';
        });
    }

    public function test_vendor_can_cancel_a_live_transfer(): void
    {
        $lead = $this->makeLead();

        $this->actingAs($this->vendor())->post('/transfers', [
            'lead_id' => $lead->id,
            'agent_id' => $this->agent()->id,
            'action' => 'transfer_now',
        ]);

        $transfer = Transfer::where('lead_id', $lead->id)->firstOrFail();

        $response = $this->actingAs($this->vendor())->post('/transfers/'.$transfer->id.'/cancel');

        $response->assertRedirect('/transfers/desk');
        $this->assertEquals('failed', $transfer->fresh()->status);
    }
}
