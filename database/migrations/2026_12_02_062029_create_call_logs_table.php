<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->nullable()->constrained('transfers')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            // inbound = the vendor called the shared DID; outbound = the
            // system dialled the agent's phone from the shared DID.
            $table->string('direction', 10)->default('inbound');
            $table->string('status', 30)->default('reserved'); // reserved | ringing | answered | joined | disconnected | failed
            // direct = Transfer Now; queued = the call waited behind a busy agent (FIFO).
            $table->string('transfer_type', 10)->default('direct');
            $table->string('twilio_call_sid')->nullable();
            // OneTimeSecret receipt identifier (metadata only). Never the
            // secret value or URL — same rule as one_time_secret_records.
            $table->string('onetime_secret_receipt')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
            $table->index(['transfer_id']);
            $table->index(['agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_logs');
    }
};
