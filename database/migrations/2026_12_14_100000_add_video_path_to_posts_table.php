<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Linimasa video posts (docs/API.md): the MP4 is stored as uploaded under
 * storage/app/public/posts; photo_path of the same post is its optional cover image.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('video_path')->nullable()->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('video_path');
        });
    }
};
