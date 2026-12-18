<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder principal para PRODUÇÃO.
 *
 * Este seeder cria apenas os dados ESSENCIAIS para o sistema funcionar:
 *   - Tabelas base (Countries, Tenants, Entities, Groups)
 *   - Usuário admin inicial
 *   - Roles do sistema
 *
 * Uso em produção:
 *   php artisan db:seed
 *
 * Para desenvolvimento/testes com dados mock, use:
 *   php artisan db:seed --class=DevelopmentSeeder
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->command->info('========================================');
        $this->command->info('     SEEDING DE PRODUÇÃO');
        $this->command->info('========================================');

        // FASE 1: Tabelas base (essenciais)
        $this->command->info("\n📦 FASE 1: Tabelas base...");
        $this->call(BaseTablesSeeder::class);

        // FASE 2: Usuário admin e Roles (essenciais)
        $this->command->info("\n👥 FASE 2: Usuário admin e Roles...");

        $this->call([
            \Database\Seeders\v_100\CreateFirstUser::class,
            \Database\Seeders\v_100\CreateRoles::class,
        ]);

        $this->command->info("\n========================================");
        $this->command->info('     PRODUÇÃO SEEDING CONCLUÍDO!');
        $this->command->info('========================================');
        $this->command->info("\nPara dados de teste/desenvolvimento, execute:");
        $this->command->info("  php artisan db:seed --class=DevelopmentSeeder");
    }
}
