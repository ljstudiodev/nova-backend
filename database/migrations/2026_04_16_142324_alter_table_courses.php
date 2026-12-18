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
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('instructor_id')->after('created_by');
            $table->unsignedBigInteger('supervisor_id')->after('instructor_id');

            if (DB::getDriverName() != 'sqlite'){
                 $table->foreign('instructor_id', 'courses_instructor_id_foreign')
                     ->references('id')
                     ->on('users')
                     ->onDelete('restrict')
                     ->onUpdate('restrict');

                 $table->foreign('supervisor_id', 'courses_supervisor_id_foreign')
                     ->references('id')
                     ->on('users')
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
        Schema::table('courses', function (Blueprint $table) {
            if (DB::getDriverName() != 'sqlite'){
                $table->dropForeign('courses_instructor_id_foreign');
                $table->dropForeign('courses_supervisor_id_foreign');
            }

            $table->dropColumn('instructor_id');
            $table->dropColumn('supervisor_id');
        });
    }
};
