<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Plain integer, no FK here: the teams table is created by a later
            // migration (100005). The FK is added there once both tables exist.
            $table->unsignedBigInteger('team_id')->nullable()->after('password');
            $table->string('status', 20)->default('active')->after('team_id'); // active | suspended
            $table->timestamp('last_login_at')->nullable()->after('status');
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['team_id', 'status', 'last_login_at']);
        });
    }
};
