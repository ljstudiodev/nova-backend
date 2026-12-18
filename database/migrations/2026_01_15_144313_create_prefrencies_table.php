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
        Schema::create('preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->enum('training_type', \App\Enums\TrainingTypes::toArray())->default('technical')->nullable();
            $table->string('extras')->nullable();
            $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite'){
                $table->foreign('user_id', 'preferences_user_id_foreign')->references('id')->on('users');
                $table->foreign('entity_id', 'preferences_entity_id_foreign')->references('id')->on('entities');
            }

            $table->unique(['user_id', 'entity_id']);
            $table->unique(['user_id', 'training_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('preferences');
    }
};
