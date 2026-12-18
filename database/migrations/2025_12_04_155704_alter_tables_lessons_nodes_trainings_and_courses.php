<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('is_optional');
            $table->unsignedTinyInteger('is_completed')->default(0)->after('vimeo_url');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->unsignedTinyInteger('is_completed')->default(0);
        });

        Schema::table('trainings', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('trainings_training_dependency_id_foreign');
            }

            $table->dropColumn('training_dependency_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('course_dependency_id')->nullable()->after('name');
            $table->float('price')->after('course_dependency_id');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('course_dependency_id','courses_course_dependency_id_foreign')
                    ->references('id')
                    ->on('courses')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->tinyInteger('is_optional')->default(0);
            $table->dropColumn('is_completed');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn('is_completed');
        });

        Schema::table('trainings', function (Blueprint $table) {
            $table->unsignedBigInteger('training_dependency_id')->nullable()->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('training_dependency_id', 'trainings_training_dependency_id_foreign')
                    ->references('id')
                    ->on('trainings')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('courses_course_dependency_id_foreign');
            }

            $table->dropColumn('course_dependency_id');
            $table->dropColumn('price');
        });
    }
};
