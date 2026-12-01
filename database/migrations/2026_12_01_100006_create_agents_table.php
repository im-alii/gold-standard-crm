<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agent profile rows extend users with the LOA role. One row per agent user.
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('status', 20)->default('Offline'); // Available | On Call | Break | Offline
            $table->boolean('queue_open')->default(true);
            $table->unsignedTinyInteger('queue_capacity')->default(2);
            $table->timestamps();
            $table->index(['user_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
