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
        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable()->after('course_id');

            if (DB::getDriverName() !== 'sqlite'){
                $table->foreign('vendor_id', 'user_has_courses_vendor_id_foreign')
                    ->references('id')
                    ->on('users')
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
        Schema::table('user_has_courses', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('user_has_courses_vendor_id_foreign');
            }
            $table->dropColumn('vendor_id');
        });
    }
};
