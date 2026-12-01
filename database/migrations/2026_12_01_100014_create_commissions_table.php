<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->decimal('projected_amount', 12, 2)->default(0);
            $table->decimal('received_amount', 12, 2)->default(0); // owner-entered actual carrier payments only
            $table->string('status', 30)->default('Projected');
            $table->timestamps();
            $table->index(['policy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};
