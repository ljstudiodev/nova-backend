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
        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->dropColumn('is_completed');
            $table->timestamp('completed_at')->nullable()->after('value_paid');
            $table->string('certificate_hash')->nullable()->after('completed_at')->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->dropColumn('completed_at');
            $table->dropColumn('certificate_hash');
            $table->boolean('is_completed')->default(false)->after('value_paid');
        });
    }
};
