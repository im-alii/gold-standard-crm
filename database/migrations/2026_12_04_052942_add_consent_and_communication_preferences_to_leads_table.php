<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Spec §3.1: intake captures "optional prospect consent/status
            // metadata". Status already exists; consent was missing.
            $table->boolean('consent_given')->nullable()->after('notes');
            // Spec §11.1 (table 14): a Lead / Prospect "must contain ...
            // communication preferences". Was missing.
            $table->string('communication_preferences')->nullable()->after('consent_given');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['consent_given', 'communication_preferences']);
        });
    }
};
