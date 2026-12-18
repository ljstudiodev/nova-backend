<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('achievement_criteria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('achievement_id');
            $table->enum('metric', \App\Enums\AchievementMetrics::toArray());
            $table->integer('target_value');
            $table->unsignedBigInteger('course_id')->nullable();
            $table->unsignedBigInteger('trail_id')->nullable();
            $table->unsignedBigInteger('training_id')->nullable();
            $table->unsignedBigInteger('exam_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->foreign('achievement_id', 'achievement_criteria_achievement_id_foreign')
                ->references('id')
                ->on('achievements')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('course_id', 'achievement_criteria_course_id_foreign')
                ->references('id')
                ->on('courses')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('trail_id', 'achievement_criteria_trail_id_foreign')
                ->references('id')
                ->on('trails')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('training_id', 'achievement_criteria_training_id_foreign')
                ->references('id')
                ->on('trainings')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('exam_id', 'achievement_criteria_exam_id_foreign')
                ->references('id')
                ->on('exams')
                ->onDelete('restrict')
                ->onUpdate('restrict');

            $table->unique(['achievement_id', 'metric', 'target_value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievement_criteria');
    }
};
