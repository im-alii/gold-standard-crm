<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // METADATA ONLY. Never store the secret value or URL here, in chat,
        // logs or analytics. One row per transfer, redeemable once by that agent.
        Schema::create('one_time_secret_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->unique()->constrained('transfers')->cascadeOnDelete();
            $table->string('provider_ref')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['transfer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('one_time_secret_records');
    }
};
