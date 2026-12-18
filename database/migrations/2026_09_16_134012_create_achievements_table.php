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
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('created_by');
            $table->string('family_key')->nullable();
            $table->enum('level', \App\Enums\AchievementLevels::toArray());
            $table->enum('icon_key', \App\Enums\AchievementIcons::toArray());
            $table->enum('background_color', \App\Enums\AchievementBackgroundColors::toArray());
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite'){
                $table->foreign('created_by', 'achievements_created_by_foreign')
                    ->references('id')
                    ->on('users')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }

            $table->unique('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
