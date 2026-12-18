<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Adiciona coluna stored (MariaDB 10.3 não suporta índices funcionais)
        DB::statement('ALTER TABLE tenants ADD COLUMN is_default_unique TINYINT AS (CASE WHEN is_default = 1 THEN 1 ELSE NULL END) STORED');

        // Cria o unique index na coluna gerada
        DB::statement('CREATE UNIQUE INDEX tenants_is_default_unique ON tenants (is_default_unique)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX tenants_is_default_unique ON tenants');
        DB::statement('ALTER TABLE tenants DROP COLUMN is_default_unique');
    }
};
