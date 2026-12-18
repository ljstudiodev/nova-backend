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
        Schema::create('lesson_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lesson_id');
            $table->string('name');
            $table->string('file_path');
            $table->timestamps();

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('lesson_id', 'lesson_attachments_lesson_id_foreign')
                    ->references('id')
                    ->on('lessons')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            }

            $table->unique(['lesson_id', 'name'], 'lesson_attachments_lesson_id_name_unique');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->string('vimeo_url')->nullable()->after('node_id');
            $table->unique('vimeo_url', 'lessons_vimeo_url_unique');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_attachments');

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('vimeo_url');
        });
    }
};
