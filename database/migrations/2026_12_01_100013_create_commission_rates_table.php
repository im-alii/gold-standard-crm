<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versioned, effective-dated rates. A rate change never rewrites history.
        Schema::create('commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('payee', 20); // Owner | VP
            $table->decimal('percentage', 6, 3)->nullable();
            $table->decimal('fixed_amount', 10, 2)->nullable();
            $table->text('advance_rules')->nullable();
            $table->text('draft_conditions')->nullable();
            $table->string('pay_cycle')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();
            $table->index(['carrier_id', 'product_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rates');
    }
};
