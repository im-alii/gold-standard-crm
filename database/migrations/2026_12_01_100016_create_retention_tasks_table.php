<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retention_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retention_case_id')->constrained('retention_cases')->cascadeOnDelete();
            $table->string('type', 40); // next_business_day | pending_7d | approval | packet_plus_7d | draft_minus_1 | draft_plus_1 | weekly_90d | monthly | quarterly | decline | failed_draft
            $table->timestamp('due_at')->nullable();
            $table->string('status', 20)->default('pending'); // pending | done | cancelled | rescheduled
            $table->timestamps();
            $table->index(['retention_case_id', 'due_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_tasks');
    }
};
