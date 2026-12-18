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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('company_alias');
            $table->string('company_name');
            $table->string('company_doc')->unique();
            $table->integer('phone')->nullable();
            $table->string('site')->nullable();
            $table->string('address');
            $table->unsignedBigInteger('country_id');
            $table->string('state')->nullable();
            $table->string('city')->nullable();
            $table->string('zipcode');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
