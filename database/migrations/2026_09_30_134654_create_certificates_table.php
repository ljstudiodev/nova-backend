<?php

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
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_hash')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_id');
            $table->boolean('is_active')->virtualAs('CASE WHEN deleted_at IS NULL THEN 1 END');
            $table->timestamp('due_date')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->foreign('user_id', 'certificates_user_id_fk')
                ->references('id')
                ->on('users')
                ->onDelete('restrict')
                ->onUpdate('restrict');

            $table->foreign('course_id', 'certificates_course_id_fk')
                ->references('id')
                ->on('courses')
                ->onDelete('restrict')
                ->onUpdate('restrict');

            $table->unique(['user_id', 'course_id', 'is_active']);
        });

        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->dropUnique(['certificate_hash']);
            $table->dropColumn('certificate_hash');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->integer('certificate_validity_months')->nullable()->after('supervisor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');

        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->string('certificate_hash')->after('completed_at')->unique()->nullable();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('certificate_validity_months');
        });
    }
};
