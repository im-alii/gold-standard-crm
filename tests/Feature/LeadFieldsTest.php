<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Vendor;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    public function test_lead_stores_consent_and_communication_preferences(): void
    {
        $lead = Lead::create([
            'client_name' => 'Test Client',
            'callback_number' => '+15551239999',
            'state' => 'TX',
            'coverage_amount' => 250000,
            'vendor_id' => Vendor::where('name', 'Vendor A')->firstOrFail()->id,
            'status' => 'new',
            'consent_given' => true,
            'communication_preferences' => 'Call mornings only, no voicemail',
        ]);

        $this->assertTrue($lead->fresh()->consent_given);
        $this->assertEquals('Call mornings only, no voicemail', $lead->fresh()->communication_preferences);
    }

    public function test_consent_and_communication_preferences_are_optional(): void
    {
        $lead = Lead::create([
            'client_name' => 'Test Client',
            'callback_number' => '+15551239999',
            'state' => 'TX',
            'vendor_id' => Vendor::where('name', 'Vendor A')->firstOrFail()->id,
            'status' => 'new',
        ]);

        $this->assertNull($lead->fresh()->consent_given);
        $this->assertNull($lead->fresh()->communication_preferences);
    }
}
