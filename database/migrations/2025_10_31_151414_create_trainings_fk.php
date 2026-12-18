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
                $table->foreign('training_dependency_id', 'trainings_training_dependency_id_foreign')
                    ->references('id')
                    ->on('trainings')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');

                $table->foreign('entity_id', 'trainings_entity_id_foreign')
                    ->references('id')
                    ->on('entities')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');

                $table->foreign('subcategory_id', 'trainings_subcategory_id_foreign')
                    ->references('id')
                    ->on('subcategories')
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
        Schema::table('trainings', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('trainings_training_dependency_id_foreign');
                $table->dropForeign('trainings_entity_id_foreign');
                $table->dropForeign('trainings_subcategory_id_foreign');
            }
        });
    }
};
