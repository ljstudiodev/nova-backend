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
        Schema::rename('subcategories', 'nodes');
        Schema::rename('categories', 'courses');
        Schema::table('nodes', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('subcategories_category_id_foreign');
            }

            $table->dropColumn('category_id');
            $table->unsignedBigInteger('course_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('course_id', 'nodes_course_id_foreign')
                    ->references('id')
                    ->on('courses')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }
        });
        Schema::table('trainings', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('trainings_subcategory_id_foreign');
            }

            $table->dropColumn('subcategory_id');
            $table->unsignedBigInteger('node_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('node_id', 'trainings_node_id_foreign')
                    ->references('id')
                    ->on('nodes')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('nodes', 'subcategories');
        Schema::rename('courses', 'categories');
        Schema::table('subcategories', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('nodes_course_id_foreign');
            }

            $table->dropColumn('course_id');
            $table->unsignedBigInteger('category_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('category_id', 'subcategories_category_id_foreign')->references('id')->on('categories');
            }
        });
        Schema::table('trainings', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('trainings_node_id_foreign');
            }

            $table->dropColumn('node_id');
            $table->unsignedBigInteger('subcategory_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('subcategory_id', 'trainings_subcategory_id_foreign')->references('id')->on('subcategories');
            }
        });
    }
};
