<?php

use App\Enums\ActivityTypes;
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
        Schema::table('activities', function (Blueprint $table) {
            $table->enum('activity_type', ActivityTypes::toArray())->change();
            $table->unsignedBigInteger('payment_id')->nullable()->after('user_progress_id');

            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite'){
                $table->foreign('payment_id', 'activities_payment_id_foreign')
                    ->references('id')
                    ->on('payments')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
            }

            $table->unique(
                ['exam_attempt_id', 'user_progress_id', 'payment_id'],
                'activities_exam_attempt_id_user_progress_id_payment_id_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite'){
                $table->dropForeign('activities_payment_id_foreign');
            }

            $table->dropIndex('activities_exam_attempt_id_user_progress_id_payment_id_unique');

            $table->dropColumn('payment_id');
            $table->enum('activity_type', [
                'TRANSACTION',
                'NODE_EXAM',
                'COURSE_EXAM',
                'LESSON_WATCH'
            ])->change();
        });
    }
};
