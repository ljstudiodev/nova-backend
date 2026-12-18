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
        Schema::table('trainings', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('trainings_node_id_foreign');
            }

            $table->dropColumn('node_id');
            $table->timestamp('created_at')->useCurrent()->change();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->change();
            $table->softDeletes();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('training_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('training_id', 'courses_training_id_foreign')
                    ->references('id')
                    ->on('trainings')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->timestamp('created_at')->useCurrent()->change();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->change();
            $table->softDeletes();
        });

        Schema::table('lessons', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('lessons_training_id_foreign');
            }

            $table->dropColumn('training_id');
            $table->unsignedBigInteger('node_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('node_id', 'lessons_node_id_foreign')
                    ->references('id')
                    ->on('nodes')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }

            $table->timestamp('created_at')->useCurrent()->change();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->change();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->unsignedBigInteger('node_id')->after('name');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('node_id','trainings_node_id_foreign')
                    ->references('id')
                    ->on('nodes')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }

            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
            $table->dropColumn('deleted_at');
        });

        Schema::table('courses', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('courses_training_id_foreign');
            }

            $table->dropColumn('training_id');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
            $table->dropColumn('deleted_at');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
            $table->dropColumn('deleted_at');
            $table->unsignedBigInteger('training_id')->after('name');
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('training_id', 'lessons_training_id_foreign')
                    ->references('id')
                    ->on('trainings')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
                $table->dropForeign('lessons_node_id_foreign');
            }
            $table->dropColumn('node_id');
        });
    }
};
