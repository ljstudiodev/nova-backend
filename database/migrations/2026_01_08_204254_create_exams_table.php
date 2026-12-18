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
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->text('description');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('node_id')->nullable();
            $table->unsignedBigInteger('course_id')->nullable();
            $table->unsignedInteger('duration_minutes');
            $table->decimal('passing_score');
            $table->unsignedInteger('max_attempts');
            $table->unsignedTinyInteger('is_active')->default(0);
            $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite'){
                $table->foreign('created_by', 'exam_created_by_foreign')
                    ->references('id')
                    ->on('users')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
                $table->foreign('node_id', 'exam_node_id_foreign')
                    ->references('id')
                    ->on('nodes')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
                $table->foreign('course_id', 'exam_course_id_foreign')
                    ->references('id')
                    ->on('courses')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
            }

            $table->unique(['name', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
