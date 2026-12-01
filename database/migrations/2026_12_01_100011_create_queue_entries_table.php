<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->unique()->constrained('transfers')->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->unsignedInteger('position'); // FIFO position, 1 = next
            $table->string('status', 20)->default('waiting'); // waiting | ringing | cancelled | expired
            $table->timestamp('enqueued_at')->useCurrent();
            $table->timestamp('expires_at')->nullable(); // max wait 5 minutes by default
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['agent_id', 'status', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
