<?php

use App\Enums\SubscriptionReasons;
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
        // 1) aceita os dois valores
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('reason', ['course_purchase', 'course_enrollment', 'instance_admin', 'admin_global', 'user_follow'])->change();
        });

        // 2) migra os dados
        DB::table('subscriptions')->where('reason', 'course_purchase')->update(['reason' => 'course_enrollment']);

        // 3) enum final
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('reason', SubscriptionReasons::toArray())->change();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1) aceita os dois valores
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('reason', ['course_purchase', 'course_enrollment', 'instance_admin', 'admin_global', 'user_follow'])->change();
        });

        // 2) devolve os dados
        DB::table('subscriptions')->where('reason', 'course_enrollment')->update(['reason' => 'course_purchase']);

        // 3) enum antigo
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('reason', ['course_purchase', 'instance_admin', 'admin_global', 'user_follow'])->change();
        });
    }
};
