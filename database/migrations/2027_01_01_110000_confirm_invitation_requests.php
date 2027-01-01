<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** People confirm their email address before the admin hears about a request. */
    public function up(): void
    {
        Schema::table('invitation_requests', function (Blueprint $table) {
            $table->string('confirmation_hash', 64)->nullable()->unique();
            $table->timestamp('confirmed_at')->nullable();
        });

        // Requests from before this step have already reached the admin.
        DB::table('invitation_requests')->update(['confirmed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('invitation_requests', function (Blueprint $table) {
            $table->dropUnique(['confirmation_hash']);
            $table->dropColumn(['confirmation_hash', 'confirmed_at']);
        });
    }
};
