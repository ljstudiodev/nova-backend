<?php

use App\Enums\ActivityTypes;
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
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->enum('activity_type', ActivityTypes::toArray());
            $table->unsignedBigInteger('exam_attempt_id')->nullable();
            $table->unsignedBigInteger('user_progress_id')->nullable();
            $table->string('ip_address', 20)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            if (DB::getDriverName() !== 'sqlite'){
                $table->foreign('user_progress_id', 'activities_user_progress_id_foreign')
                    ->references('id')
                    ->on('user_progress')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');

                $table->foreign('exam_attempt_id', 'activities_exam_attempt_id_foreign')
                    ->references('id')
                    ->on('exam_attempts')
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
        Schema::dropIfExists('activities');
    }
};
