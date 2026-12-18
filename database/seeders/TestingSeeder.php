<?php

namespace Database\Seeders;

use App\Enums\RoleNames;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Seeder mínimo para ambiente de testes.
 *
 * Este seeder cria APENAS os dados essenciais para os testes funcionarem:
 *   - Roles do sistema
 *
 * NÃO cria dados de exemplo (Tenants, Entities, Groups, Countries)
 * para evitar conflitos com factories que criam registros com IDs específicos.
 */
class TestingSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRoles();
    }

    private function seedRoles(): void
    {
        $roles = RoleNames::toArray();

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role, 'guard_name' => 'api']
            );
        }
    }
}
