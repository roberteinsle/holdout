<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** For the admin area: blocking households and accounts, and settings changed while the app runs. */
    public function up(): void
    {
        Schema::table('households', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('blocked_at');
        });

        Schema::table('households', function (Blueprint $table) {
            $table->dropColumn('blocked_at');
        });
    }
};
