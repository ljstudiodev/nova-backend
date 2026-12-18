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
        Schema::table('user_has_trainings', function (Blueprint $table) {
            if(DB::getDriverName() !== 'sqlite') {
                $table->foreign('user_id', 'user_has_trainings_user_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('training_id', 'user_has_trainings_training_id_foreign')
                    ->references('id')
                    ->on('trainings')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_has_trainings', function (Blueprint $table){
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('user_has_trainings_user_id_foreign');
                $table->dropForeign('user_has_trainings_training_id_foreign');
            }
        });
    }
};
