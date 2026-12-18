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
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('media_path')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('voucher')->after('is_contact_public')->unique()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('media_path');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('voucher');
        });
    }
};
