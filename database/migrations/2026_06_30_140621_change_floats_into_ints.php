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
        Schema::table('courses', function (Blueprint $table) {
            $table->integer('price')->change();
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->integer('passing_score')->change();
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->integer('score')->change();
        });

        Schema::table('exam_questions', function (Blueprint $table) {
            $table->integer('score')->change();
        });

        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->integer('value_paid')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->decimal('price')->change();
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->decimal('passing_score')->change();
        });

        Schema::table('score', function (Blueprint $table) {
            $table->decimal('score')->change();
        });

        Schema::table('exam_questions', function (Blueprint $table) {
            $table->decimal('score')->change();
        });

        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->decimal('value_paid')->change();
        });
    }
};
