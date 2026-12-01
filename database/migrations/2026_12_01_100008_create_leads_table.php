<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('callback_number', 30);
            $table->string('state', 2);
            $table->decimal('coverage_amount', 12, 2)->nullable();
            $table->string('lead_source')->nullable();
            $table->string('campaign')->nullable();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('vendor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('vendor_reference')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('new'); // new | transferred | queued | closed
            $table->timestamps();
            $table->index(['vendor_id', 'created_at']);
            $table->index(['state', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
