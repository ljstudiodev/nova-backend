<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder para ambiente de desenvolvimento/testes.
 *
 * Este seeder cria dados MOCK para facilitar o desenvolvimento e testes.
 * NÃO deve ser executado em produção.
 *
 * Uso:
 *   php artisan db:seed --class=DevelopmentSeeder
 *
 * Ou após migrate:fresh (apenas em desenvolvimento):
 *   php artisan migrate:fresh --seed --seeder=DevelopmentSeeder
 *
 * Este seeder inclui:
 *   - Todos os seeders de produção (DatabaseSeeder)
 *   - Dados mock adicionais (usuários de teste, cursos, etc.)
 */
class DevelopmentSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Verificar se estamos em ambiente de produção
        if (app()->environment('production')) {
            $this->command->error('⚠️  ATENÇÃO: Este seeder não pode ser executado em produção!');
            $this->command->error('   Use apenas: php artisan db:seed');
            return;
        }

        $this->command->info('========================================');
        $this->command->info('   SEEDING DE DESENVOLVIMENTO/TESTES');
        $this->command->info('========================================');
        $this->command->warn('⚠️  Criando dados MOCK - não use em produção!');

        // FASE 1: Executar seeders de produção primeiro
        $this->command->info("\n🏭 Executando seeders de produção...");
        $this->call(DatabaseSeeder::class);

        // FASE 2: Dados mock adicionais
        $this->command->info("\n🧪 Criando dados de teste/mock...");

        // Entities e Groups de exemplo (não existem em produção)
        $this->call(DevelopmentBaseDataSeeder::class);

        // Customers mock (antes dos usuários: Manager precisa de customer_id)
        $this->command->info("\n🏢 Customers mock...");
        $this->call(CustomersSeeder::class);

        // Usuários de teste com diferentes roles
        $this->command->info("\n👥 Usuários de teste...");
        $this->call(UsersSeeder::class);

        // Hierarquia completa de cursos
        $this->command->info("\n📚 Cursos, Nodes e Lessons mock...");
        $this->call(CourseHierarchySeeder::class);

        // Trilhas e relacionamentos
        $this->command->info("\n🛤️ Trilhas e relacionamentos mock...");
        $this->call(TrailsAndRelationsSeeder::class);

        // Exames e tentativas
        $this->command->info("\n📝 Exames e tentativas mock...");
        $this->call(ExamsSeeder::class);

        // Dados da Home page
        $this->command->info("\n🏠 Dados da Home page...");
        $this->call(HomepageDataSeeder::class);

        // Artigos de newsletter
        $this->command->info("\n📰 Artigos de newsletter...");
        $this->call(NewsletterSeeder::class);

        $this->command->info("\n========================================");
        $this->command->info('   DESENVOLVIMENTO SEEDING CONCLUÍDO!');
        $this->command->info('========================================');
        $this->command->info("\nDados criados para teste:");
        $this->command->info("  - Usuários: developer@test.com, admin@test.com, etc.");
        $this->command->info("  - Senha padrão: password123");
    }
}
