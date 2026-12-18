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
            $table->unsignedBigInteger('payment_id')->nullable()->after('value_paid');
            $table->foreign('payment_id', 'user_has_courses_payment_id_foreign')
                ->references('id')
                ->on('payments')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->dropForeign('user_has_courses_payment_id_foreign');
            $table->dropColumn('payment_id');
        });
    }
};
