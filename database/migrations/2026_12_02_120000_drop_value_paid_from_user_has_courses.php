<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O valor pago passa a ficar em payments.value_paid (é a cobrança que conhece o valor).
     */
    public function up(): void
    {
        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->dropColumn('value_paid');
        });
    }

    public function down(): void
    {
        Schema::table('user_has_courses', function (Blueprint $table) {
            $table->integer('value_paid')->default(0)->after('course_id');
        });
    }
};
