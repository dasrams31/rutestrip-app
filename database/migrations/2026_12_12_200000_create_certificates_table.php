<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hike certificates (/sertifikat, or the certificate subdomain). A signed-in hiker
 * asks for one with a photo of themselves on the mountain; an admin approves or
 * rejects it at /admin/sertifikat. route_name keeps the certificate readable when
 * the route is deleted. photo_lat/lng/taken_at come from the photo's EXIF (when it
 * has any) and photo_distance_km is how far that point is from the route's track:
 * hints for the admin, not proof.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hiking_route_id')->nullable()->constrained()->nullOnDelete();
            $table->string('route_name');
            $table->string('hiker_name', 80);
            $table->date('hiked_on');
            $table->string('photo_path');
            $table->boolean('photo_public')->default(true);
            $table->decimal('photo_lat', 9, 6)->nullable();
            $table->decimal('photo_lng', 9, 6)->nullable();
            $table->timestamp('photo_taken_at')->nullable();
            $table->float('photo_distance_km')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('review_note', 300)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
