<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class CustomersSeeder extends Seeder
{
    /**
     * Seed customers.
     * Depende de: Countries, Tenants
     */
    public function run(): void
    {
        $country = Country::first();
        $tenant = Tenant::first();

        if (!$country) {
            $this->command->error('✗ Countries must be seeded first!');
            return;
        }

        // customers.tenant_id e NOT NULL: sem tenant nao ha como criar customer.
        if (!$tenant) {
            $this->command->error('✗ Tenants must be seeded first!');
            return;
        }

        $customers = [
            [
                'tenant_id' => $tenant->id,
                'company_alias' => 'Alfa Corp',
                'company_name' => 'Empresa 1',
                'company_doc' => '12.345.678/0001-90',
                'phone' => '(11) 3456-7890',
                'site' => 'https://alfa.example.com',
                'country_id' => $country->id,
                'state' => 'Estado 1',
                'city' => 'Cidade 1',
                'zipcode' => '01310-100',
                'address' => 'Rua Exemplo, 100',
            ],
            [
                'tenant_id' => $tenant->id,
                'company_alias' => 'Beta Corp',
                'company_name' => 'Empresa 2',
                'company_doc' => '98.765.432/0001-10',
                'phone' => '(21) 2345-6789',
                'site' => 'https://beta.example.com',
                'country_id' => $country->id,
                'state' => 'Estado 1',
                'city' => 'Cidade 1',
                'zipcode' => '22250-040',
                'address' => 'Rua Exemplo, 100',
            ],
            [
                // Customer sempre pertence a um tenant (um Manager so pode ter customer do proprio tenant)
                'tenant_id' => (Tenant::where('name', 'Beta')->first() ?? $tenant)->id,
                'company_alias' => 'Gama Corp',
                'company_name' => 'Empresa 3',
                'company_doc' => '11.222.333/0001-44',
                'phone' => '(51) 3333-4444',
                'site' => 'https://gama.example.com',
                'country_id' => $country->id,
                'state' => 'Estado 1',
                'city' => 'Cidade 1',
                'zipcode' => '90035-003',
                'address' => 'Rua Exemplo, 100',
            ],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(
                ['company_doc' => $customer['company_doc']],
                $customer
            );
        }

        $this->command->info('✓ Customers seeded: ' . Customer::count());
    }
}
