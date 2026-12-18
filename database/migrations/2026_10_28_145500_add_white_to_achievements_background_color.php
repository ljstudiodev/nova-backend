<?php

use App\Enums\AchievementBackgroundColors;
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
        Schema::table('achievements', function (Blueprint $table) {
            $table->enum('background_color', AchievementBackgroundColors::toArray())->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('achievements', function (Blueprint $table) {
            $table->enum('background_color', [
                '#b91c1c',
                '#c2410c',
                '#b45309',
                '#ca8a04',
                '#4d7c0f',
                '#15803d',
                '#0f766e',
                '#0e7490',
                '#0369a1',
                '#1d4ed8',
                '#6d28d9',
                '#a21caf',
                '#be185d',
                '#be123c',
                '#3f3f46',
            ])->change();
        });
    }
};
