<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Models\Vendor;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The every-minute queue sweep: stale waiting entries expire, the next
 * queued transfer is dialled behind a free agent, and a busy agent's
 * queue is left alone. All Twilio calls are faked.
 */
class ProcessTransferQueueTest extends TestCase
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
        $agent = Agent::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
        $agent->user->update(['phone' => '+15551230001']);

        return $agent;
    }

    private function makeTransfer(Agent $agent, string $status = 'reserved'): Transfer
    {
        $vendor = Vendor::where('name', 'Vendor A')->firstOrFail();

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
            'status' => $status,
            'reserved_at' => now(),
        ]);
    }

    private function makeQueued(Agent $agent, int $position = 1, bool $stale = false): Transfer
    {
        $transfer = $this->makeTransfer($agent);

        QueueEntry::create([
            'transfer_id' => $transfer->id,
            'agent_id' => $agent->id,
            'position' => $position,
            'status' => 'waiting',
            'enqueued_at' => now()->subMinutes($stale ? 10 : 1),
            'expires_at' => $stale ? now()->subMinute() : now()->addMinutes(5),
        ]);

        return $transfer;
    }

    public function test_expires_stale_queued_transfers(): void
    {
        $agent = $this->agent();
        $transfer = $this->makeQueued($agent, 1, true);

        $this->artisan('transfers:process-queue')->assertExitCode(0);

        $this->assertEquals('expired', QueueEntry::where('transfer_id', $transfer->id)->first()->status);
        $this->assertEquals('failed', $transfer->fresh()->status);
        $this->assertEquals('Available', $agent->fresh()->status);

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/Calls.json');
        });
    }

    public function test_promotes_next_queued_transfer_for_free_agent(): void
    {
        $agent = $this->agent();
        $transfer = $this->makeQueued($agent);

        $this->artisan('transfers:process-queue')->assertExitCode(0);

        $this->assertEquals('ringing', $transfer->fresh()->status);
        $this->assertEquals('ringing', QueueEntry::where('transfer_id', $transfer->id)->first()->status);
        $this->assertEquals('On Call', $agent->fresh()->status);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/Calls.json')
                && $request->data()['To'] === '+15551230001';
        });
    }

    public function test_does_not_promote_behind_busy_agent(): void
    {
        $agent = $this->agent();
        $agent->update(['status' => 'On Call']);

        $live = $this->makeTransfer($agent, 'joined');
        $live->update(['external_call_id' => 'CAlive']);

        $queued = $this->makeQueued($agent);

        $this->artisan('transfers:process-queue')->assertExitCode(0);

        $this->assertEquals('reserved', $queued->fresh()->status);
        $this->assertEquals('waiting', QueueEntry::where('transfer_id', $queued->id)->first()->status);

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/Calls.json');
        });
    }
}
