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
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('training_id', 'lessons_training_id_foreign')
                    ->references('id')
                    ->on('trainings')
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
        Schema::table('lessons', function (Blueprint $table){
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('lessons_training_id_foreign');
            }
        });
    }
};
