<?php

use App\Enums\DeviceTypes;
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
        Schema::table('activities', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->string('browser')->nullable()->after('ip_address');
            $table->string('os')->nullable()->after('browser');
            $table->enum('device_type', DeviceTypes::toArray())->nullable()->after('os');
            $table->string('device')->nullable()->after('device_type');
            $table->string('robot')->nullable()->after('device');

            if (DB::getDriverName() !== 'sqlite'){
                $table->foreign('user_id', 'activities_user_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('activities_user_id_foreign');
            }

            $table->dropColumn(['user_id', 'browser', 'os', 'device_type', 'device', 'robot']);
        });
    }
};
