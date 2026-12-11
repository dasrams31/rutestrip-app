<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usability_tests', function (Blueprint $table) {
            $table->id();
            $table->string('respondent_name');
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('experience', 20);
            $table->boolean('name_consent')->default(false);
            // One entry per task: {"t1": {"result": "berhasil", "seconds": 42, "note": "..."}, ...}
            $table->json('tasks');
            $table->text('offline_answer')->nullable();
            foreach (range(1, 10) as $i) {
                $table->unsignedTinyInteger('q' . $i);
            }
            $table->decimal('score', 5, 2);
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usability_tests');
    }
};
