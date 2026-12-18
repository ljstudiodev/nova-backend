<?php

namespace Database\Seeders;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Usuários de teste (senha: password123). Vínculos de escopo:
 *
 * | Conta               | Role     | Tenant           | Customer   |
 * |---------------------|----------|------------------|------------|
 * | director@test.com   | Director | Nova Training | —          |
 * | manager@test.com    | Manager  | Nova Training | Alfa Corp   |
 * | director2@test.com  | Director | Beta              | —          |
 * | manager2@test.com   | Manager  | Nova Training | Beta Corp |
 *
 * Developer e Admin não têm tenant/customer (Admin nunca; Developer sem regra). Trainer e Students
 * pertencem ao tenant Nova Training, sem customer.
 * Requer BaseTablesSeeder e CustomersSeeder executados antes.
 */
class UsersSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        $users = [
            [
                'name' => 'Usuário Dev',
                'email' => 'developer@test.com',
                'user_doc' => '11111111111',
                'phone' => '11999990001',
                'role' => RoleNames::DEVELOPER->value,
            ],
            [
                'name' => 'Usuário Admin',
                'email' => 'admin@test.com',
                'user_doc' => '22222222222',
                'phone' => '11999990002',
                'role' => RoleNames::ADMIN->value,
            ],
            [
                'name' => 'Usuário Trainer',
                'email' => 'trainer@test.com',
                'user_doc' => '33333333333',
                'phone' => '11999990003',
                'role' => RoleNames::TRAINER->value,
                'tenant' => 'Nova Training',
            ],
            [
                'name' => 'Usuário Diretor 1',
                'email' => 'director@test.com',
                'user_doc' => '44444444444',
                'phone' => '11999990004',
                'role' => RoleNames::DIRECTOR->value,
                'tenant' => 'Nova Training',
            ],
            [
                'name' => 'Usuário Gerente 1',
                'email' => 'manager@test.com',
                'user_doc' => '55555555555',
                'phone' => '11999990005',
                'role' => RoleNames::MANAGER->value,
                'customer' => '12.345.678/0001-90', // Alfa Corp (tenant Nova Training)
            ],
            // Segundo par, para testar isolamento de escopo (PERM-008).
            [
                'name' => 'Usuário Diretor 2',
                'email' => 'director2@test.com',
                'user_doc' => '12121212121',
                'phone' => '11999990011',
                'role' => RoleNames::DIRECTOR->value,
                'tenant' => 'Beta',
            ],
            [
                'name' => 'Usuário Gerente 2',
                'email' => 'manager2@test.com',
                'user_doc' => '13131313131',
                'phone' => '11999990012',
                'role' => RoleNames::MANAGER->value,
                'customer' => '98.765.432/0001-10', // Beta Corp (tenant Nova Training)
            ],
            [
                'name' => 'Aluno 1',
                'email' => 'student1@test.com',
                'user_doc' => '66666666666',
                'phone' => '11999990006',
                'role' => RoleNames::STUDENT->value,
                'tenant' => 'Nova Training',
            ],
            [
                'name' => 'Aluno 2',
                'email' => 'student2@test.com',
                'user_doc' => '77777777777',
                'phone' => '11999990007',
                'role' => RoleNames::STUDENT->value,
                'tenant' => 'Nova Training',
            ],
            [
                'name' => 'Aluno 3',
                'email' => 'student3@test.com',
                'user_doc' => '88888888888',
                'phone' => '11999990008',
                'role' => RoleNames::STUDENT->value,
                'tenant' => 'Nova Training',
            ],
            [
                'name' => 'Aluno 4',
                'email' => 'student4@test.com',
                'user_doc' => '99999999999',
                'phone' => '11999990009',
                'role' => RoleNames::STUDENT->value,
                'tenant' => 'Nova Training',
            ],
            [
                'name' => 'Aluno 5',
                'email' => 'student5@test.com',
                'user_doc' => '10101010101',
                'phone' => '11999990010',
                'role' => RoleNames::STUDENT->value,
                'tenant' => 'Nova Training',
            ],
        ];

        foreach ($users as $userData) {
            $scope = $this->resolveScope($userData);

            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name'              => $userData['name'],
                    'user_doc'          => $userData['user_doc'],
                    'phone'             => $userData['phone'],
                    'password'          => $password,
                    'email_verified_at' => now(),
                ] + $scope
            );

            // Conta já existente sem vínculo: preenche só o que está nulo, sem sobrescrever.
            foreach ($scope as $column => $value) {
                if ($user->{$column} === null) {
                    $user->{$column} = $value;
                }
            }
            if ($user->isDirty()) {
                $user->save();
            }

            if (! $user->hasAnyRole()) {
                $user->assignRole($userData['role']);
            }
        }
    }

    /**
     * Resolve tenant_id / customer_id a partir das chaves 'tenant' (nome) e 'customer' (company_doc).
     * Depende de TenantS (BaseTablesSeeder) e Customers (CustomersSeeder) já executados.
     */
    private function resolveScope(array $userData): array
    {
        $scope = [];

        if (isset($userData['customer'])) {
            $customer = Customer::where('company_doc', $userData['customer'])->first();

            if ($customer) {
                $scope['customer_id'] = $customer->id;
                // Mantém o tenant do usuário coerente com o do cliente (customer sempre tem tenant).
                $scope['tenant_id'] = $customer->tenant_id;
            } else {
                $this->command?->warn("Customer {$userData['customer']} não encontrado para {$userData['email']} (rode CustomersSeeder antes).");
            }
        }

        if (isset($userData['tenant'])) {
            $tenant = Tenant::where('name', $userData['tenant'])->first();

            if ($tenant) {
                $scope['tenant_id'] = $tenant->id;
            } else {
                $this->command?->warn("Tenant {$userData['tenant']} não encontrado para {$userData['email']} (rode BaseTablesSeeder antes).");
            }
        }

        return $scope;
    }
}
