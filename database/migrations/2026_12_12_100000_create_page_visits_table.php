<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per page view (admin /admin/pengunjung). Written by
 * App\Http\Middleware\TrackVisit. No cookie and no address is stored:
 * "visitor" is a hash of day + IP + browser + app key, so it changes every
 * day and cannot be turned back into an address. Rows older than 90 days
 * are pruned (PageVisit::prunable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->char('visitor', 64);
            $table->string('path', 191);
            $table->string('referrer', 191)->nullable();
            $table->string('device', 16);
            $table->boolean('is_member')->default(false);
            $table->timestamp('created_at')->nullable();

            $table->index(['day', 'visitor']);
            $table->index(['day', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};
