<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retention_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->foreignId('officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('risk_level', 20)->default('normal'); // low | normal | high
            $table->string('status', 20)->default('open'); // open | in_progress | closed
            $table->timestamps();
            $table->index(['officer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_cases');
    }
};
