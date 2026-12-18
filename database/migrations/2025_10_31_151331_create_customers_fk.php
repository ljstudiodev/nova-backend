<?php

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
        Schema::table('customers', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('tenant_id', 'customers_tenant_id_foreign')
                    ->references('id')
                    ->on('tenants')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');

                $table->foreign('country_id', 'customers_country_id_foreign')
                    ->references('id')
                    ->on('countries')
                    ->onDelete('restrict')
                    ->onUpdate('restrict');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('customers_tenant_id_foreign');
                $table->dropForeign('customers_country_id_foreign');
            }
        });
    }
};
