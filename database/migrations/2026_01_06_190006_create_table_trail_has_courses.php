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
        Schema::create('trail_has_courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trail_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedInteger('order');
            $table->timestamp('created_at')->useCurrent()->change();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->change();
            $table->softDeletes();

            if (DB::getDriverName() !== 'sqlite'){
                $table->foreign('trail_id', 'trail_has_courses_trail_id_foreign')->references('id')->on('trails');
                $table->foreign('course_id', 'trail_has_courses_course_id_foreign')->references('id')->on('courses');
            }

            $table->unique(['trail_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trail_has_courses');
    }
};
