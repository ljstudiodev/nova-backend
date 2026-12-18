<?php

use App\Enums\Payment\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_method', PaymentMethod::toArray())->change();
            $table->string('key_invoice')->nullable()->after('key_cancel');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('key_invoice');
            $table->enum('payment_method', array_values(array_diff(PaymentMethod::toArray(), ['BOLETO'])))->change();
        });
    }
};
