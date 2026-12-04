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
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('vicidial_user');
        });

        Schema::table('transfers', function (Blueprint $table) {
            // Drop the foreign key first: SQLite refuses to drop a column
            // that is still part of a foreign key definition.
            $table->dropForeign(['vendor_user_id']);
        });

        Schema::table('transfers', function (Blueprint $table) {
            $table->dropColumn('vendor_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('vicidial_user', 100)->nullable()->after('phone');
        });

        Schema::table('transfers', function (Blueprint $table) {
            $table->foreignId('vendor_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }
};
