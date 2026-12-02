<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // VICIdial agent login for this user: the fronter login for a
            // vendor user, the closer login for an agent user. Sent as
            // agent_user to the VICIdial Agent API.
            $table->string('vicidial_user', 100)->nullable()->after('phone');
        });

        Schema::table('transfers', function (Blueprint $table) {
            // Vendor user who initiated the transfer — the VICIdial
            // fronter whose live call is transferred to the closer.
            $table->foreignId('vendor_user_id')->nullable()->after('vendor_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('call_logs', function (Blueprint $table) {
            // Provider-neutral call id. Was twilio_call_sid; Twilio was
            // removed in favour of VICIdial.
            $table->renameColumn('twilio_call_sid', 'provider_call_id');
        });
    }

    public function down(): void
    {
        Schema::table('call_logs', function (Blueprint $table) {
            $table->renameColumn('provider_call_id', 'twilio_call_sid');
        });

        Schema::table('transfers', function (Blueprint $table) {
            $table->dropForeign(['vendor_user_id']);
            $table->dropColumn('vendor_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('vicidial_user');
        });
    }
};
