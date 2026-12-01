<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->string('state', 2); // US state abbreviation, normalised uppercase
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->date('expires_at')->nullable();
            $table->boolean('suspended')->default(false);
            $table->timestamps();
            $table->index(['state', 'carrier_id']);
            $table->index(['agent_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_licenses');
    }
};
