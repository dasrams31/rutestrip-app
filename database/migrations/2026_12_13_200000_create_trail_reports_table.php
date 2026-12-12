<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trail condition reports from hikers. Shown on the route page after an admin approves them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trail_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hiking_route_id')->constrained()->cascadeOnDelete();
            $table->date('hiked_on');
            $table->string('state', 16);            // open | caution | closed
            $table->string('water', 16)->nullable(); // available | dry | null = not stated
            $table->text('note');
            $table->string('status', 16)->default('pending')->index(); // pending | approved | rejected
            $table->string('review_note', 300)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['hiking_route_id', 'status', 'hiked_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trail_reports');
    }
};
