<?php

use App\Enums\SubscriptionReasons;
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
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('reason', [
                'course_purchase',
                SubscriptionReasons::INSTANCE_ADMIN->value,
                SubscriptionReasons::ADMIN_GLOBAL->value,
                SubscriptionReasons::USER_FOLLOW->value
            ])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('reason', [
                'course_purchase',
                SubscriptionReasons::INSTANCE_ADMIN->value,
                SubscriptionReasons::ADMIN_GLOBAL->value,
            ])->change();
        });
    }
};
