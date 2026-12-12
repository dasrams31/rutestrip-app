<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Profile photo (storage/app/public/avatars) and the Google account id for "Masuk dengan Google". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->string('google_id', 64)->nullable()->unique();
            // Linimasa notifications (likes, comments, new followers) newer than this are unread.
            $table->timestamp('notifications_read_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['avatar_path', 'google_id', 'notifications_read_at']);
        });
    }
};
