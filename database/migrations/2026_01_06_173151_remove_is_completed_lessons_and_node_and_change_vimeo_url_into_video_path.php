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
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('is_completed');
            $table->renameColumn('vimeo_url', 'video_path')->nullable();
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn('is_completed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->boolean('is_completed')->after('node_id')->default(false);
            $table->renameColumn('video_path', 'vimeo_url');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->boolean('is_completed')->after('course_id')->default(false);
        });
    }
};
