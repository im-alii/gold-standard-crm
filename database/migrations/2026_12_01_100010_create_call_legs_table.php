<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained('transfers')->cascadeOnDelete();
            $table->string('leg', 20); // vendor | client | agent
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('result', 40)->nullable();
            $table->timestamps();
            $table->index(['transfer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_legs');
    }
};
