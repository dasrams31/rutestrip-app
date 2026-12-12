<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Text the hiker writes for the certificate: a mountain and trail that are not in
 * the route list (hiking_route_id stays null then), the summit elevation, a quote
 * and the group they hiked with. All of it is shown to the admin before it is issued.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('mountain_name', 80)->nullable()->after('route_name');
            $table->string('trail_name', 80)->nullable()->after('mountain_name');
            $table->unsignedSmallInteger('summit_elevation_m')->nullable()->after('trail_name');
            $table->string('team_name', 60)->nullable()->after('summit_elevation_m');
            $table->string('quote', 160)->nullable()->after('team_name');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['mountain_name', 'trail_name', 'summit_elevation_m', 'team_name', 'quote']);
        });
    }
};
