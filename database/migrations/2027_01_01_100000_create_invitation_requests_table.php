<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** People who ask the operator of a public installation for an invitation. */
    public function up(): void
    {
        Schema::create('invitation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone', 50)->nullable();
            $table->text('message');
            $table->string('locale', 5);
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });

        // "Paused" is now one of three choices.
        if (DB::table('settings')->where('key', 'registration_paused')->delete() > 0) {
            DB::table('settings')->insert(['key' => 'registration', 'value' => 'closed']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_requests');
        DB::table('settings')->where('key', 'registration')->delete();
    }
};
