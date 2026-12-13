<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the hiker plans to be back at the trailhead: the tracking page warns once it has passed. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_shares', function (Blueprint $table) {
            $table->timestamp('due_back_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('live_shares', function (Blueprint $table) {
            $table->dropColumn('due_back_at');
        });
    }
};
