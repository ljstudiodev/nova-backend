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
        Schema::create('payment_authentications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->uuid('md')->unique();
            $table->string('transaction_id')->unique();
            $table->char('card_fingerprint', 64)->nullable();
            $table->unsignedBigInteger('tx_id')->nullable();
            $table->string('xid')->nullable();
            $table->string('protocol')->nullable();
            $table->enum('status', \App\Enums\Payment\Payment3DSStatus::toArray());
            $table->string('eci', 2)->nullable();
            $table->text('cavv')->nullable();
            $table->uuid('ds_trans_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite'){
                $table->foreign('payment_id')
                    ->references('id')
                    ->on('payments')
                    ->onUpdate('restrict')
                    ->onDelete('restrict');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_authentications');
    }
};
