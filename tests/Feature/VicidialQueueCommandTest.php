<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Telephony\TransferService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VicidialQueueCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    private function vendor(): User
    {
        return User::where('email', 'vendor@example.test')->firstOrFail();
    }

    private function agent(): Agent
    {
        return Agent::whereHas('user', fn ($q) => $q->where('email', 'agent1@example.test'))->firstOrFail();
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

    private function service(): TransferService
    {
        return app(TransferService::class);
    }

    public function test_command_expires_stale_queued_entries(): void
    {
        $this->agent()->update(['status' => 'On Call']);

        $result = $this->service()->createTransfer($this->makeLead(), $this->agent(), 'queued', $this->vendor());
        $transfer = $result['transfer'];

        QueueEntry::where('transfer_id', $transfer->id)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('transfers:process-queue')->assertSuccessful();

        $this->assertEquals('expired', QueueEntry::where('transfer_id', $transfer->id)->firstOrFail()->status);
        $this->assertEquals('failed', $transfer->fresh()->status);
        $this->assertStringContainsString('expired', $transfer->fresh()->failure_reason ?? '');
    }

    public function test_command_promotes_next_queued_transfer_when_agent_is_free(): void
    {
        $this->agent()->update(['status' => 'On Call']);

        $result = $this->service()->createTransfer($this->makeLead(), $this->agent(), 'queued', $this->vendor());
        $transfer = $result['transfer'];

        // The live call in front of the queue ended; the agent is free now.
        $this->agent()->update(['status' => 'Available']);

        $this->artisan('transfers:process-queue')->assertSuccessful();

        $this->assertEquals('ringing', $transfer->fresh()->status);
        $this->assertEquals('ringing', QueueEntry::where('transfer_id', $transfer->id)->firstOrFail()->status);
    }

    public function test_command_syncs_a_ringing_demo_transfer_to_joined(): void
    {
        $result = $this->service()->createTransfer($this->makeLead(), $this->agent(), 'direct', $this->vendor());
        $transfer = $result['transfer'];
        $this->service()->dialAgent($transfer);

        $this->assertEquals('ringing', $transfer->fresh()->status);

        $this->artisan('transfers:process-queue')->assertSuccessful();

        $this->assertEquals('joined', $transfer->fresh()->status);
    }

    public function test_command_fails_a_ringing_transfer_past_the_no_answer_timeout(): void
    {
        config(['telephony.provider' => 'vicidial']);
        config(['telephony.vicidial.base_url' => 'https://dialer.example.test']);
        config(['telephony.vicidial.api_user' => 'apiuser']);
        config(['telephony.vicidial.api_pass' => 'api-pass']);

        Http::fake([
            '*non_agent_api.php*' => Http::response('SUCCESS: agent_stats - agent1|READY|0|0|0|0', 200),
        ]);

        $transfer = Transfer::create([
            'lead_id' => $this->makeLead()->id,
            'vendor_id' => Vendor::where('name', 'Vendor A')->firstOrFail()->id,
            'vendor_user_id' => $this->vendor()->id,
            'agent_id' => $this->agent()->id,
            'status' => 'ringing',
            'reserved_at' => now()->subHours(2),
        ]);

        // updated_at tracks the dial; push it past the timeout.
        Transfer::whereKey($transfer->id)->update(['updated_at' => now()->subHours(2)]);

        $this->artisan('transfers:process-queue')->assertSuccessful();

        $this->assertEquals('failed', $transfer->fresh()->status);
        $this->assertStringContainsString('did not answer', $transfer->fresh()->failure_reason ?? '');
    }
}
