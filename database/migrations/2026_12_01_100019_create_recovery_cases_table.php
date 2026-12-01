<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chargeback rescue board. Only the Owner (or authorised admin) may set
        // "Recovery Confirmed / Saved", on carrier-verified criteria.
        Schema::create('recovery_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->foreignId('chargeback_id')->nullable()->constrained('chargebacks')->nullOnDelete();
            $table->foreignId('assigned_officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('state', 40)->default('New'); // New | Assigned | Attempted | Reached | Client Action Pending | Carrier / Agent Assistance | Potential Save | Recovery Confirmed / Saved | Unrecoverable
            $table->foreignId('verified_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamps();
            $table->index(['policy_id']);
            $table->index(['state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recovery_cases');
    }
};
