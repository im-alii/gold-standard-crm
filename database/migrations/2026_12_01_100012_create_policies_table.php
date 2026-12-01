<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('transfer_id')->nullable()->constrained('transfers')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('vp_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('carrier_name')->nullable();
            $table->string('product_name')->nullable();
            $table->decimal('face_amount', 12, 2)->nullable();
            $table->decimal('periodic_premium', 10, 2)->nullable();
            $table->string('payment_frequency', 20)->nullable(); // monthly | quarterly | semiannual | annual
            $table->decimal('calculated_ap', 12, 2)->nullable(); // AP = periodic premium x periods per year
            $table->date('initial_draft_date')->nullable();
            $table->date('submitted_date')->nullable();
            $table->string('carrier_reference')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('app_status', 20)->nullable(); // Draft Entry | Submitted | Pending | Approved | Declined | Withdrawn
            $table->string('policy_status', 30)->nullable(); // Issued | Awaiting First Draft | Paid In Force | Lapsed | Cancelled | Reinstated
            $table->string('commission_status', 30)->nullable(); // Projected | Awaiting Carrier Payment | Partially Paid | Paid | Chargeback | Adjustment
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
            $table->index(['vendor_id', 'agent_id', 'policy_status', 'submitted_date']);
            $table->index(['agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
