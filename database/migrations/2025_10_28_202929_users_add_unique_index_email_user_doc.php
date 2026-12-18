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
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');

            $table->unsignedInteger('customer_id')->nullable()->after('id');
            $table->string('user_doc')->after('password');
            $table->string('phone', 20)->nullable()->after('user_doc');
            $table->unique(['email', 'user_doc'], 'users_email_userdoc_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_userdoc_unique');

            $table->dropColumn('customer_id');
            $table->dropColumn('user_doc');
            $table->dropColumn('phone');

            $table->unique('email','users_email_unique');
        });
    }
};
