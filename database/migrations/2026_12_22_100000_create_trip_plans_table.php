<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trip plans a signed-in hiker saved from "Rencana pendakian": only the inputs, the schedule is worked out again on the page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hiking_route_id')->constrained()->cascadeOnDelete();
            $table->date('hike_date');
            $table->string('start', 5);              // 06:00
            $table->string('pace', 10);              // cepat | biasa | santai
            $table->unsignedTinyInteger('stops')->default(0);
            $table->unsignedTinyInteger('rest')->default(10);
            $table->unsignedTinyInteger('load')->default(0);
            $table->unsignedTinyInteger('weight')->default(60);
            $table->timestamps();
            $table->index(['user_id', 'hike_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_plans');
    }
};
