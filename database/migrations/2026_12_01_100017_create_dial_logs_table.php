<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dial_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retention_case_id')->nullable()->constrained('retention_cases')->nullOnDelete();
            $table->foreignId('officer_id')->constrained('users')->cascadeOnDelete();
            $table->string('outcome', 40)->nullable(); // Reached | No Answer | Left Voicemail | Wrong Number | Call Back Requested | Policy Confirmed | Packet Not Received | Payment Concern | Carrier Transfer | Agent Required | Declined-Rewrite Needed | Do Not Call
            $table->unsignedInteger('talk_seconds')->default(0);
            $table->string('caller_id_used', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['officer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dial_logs');
    }
};
