<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class BaseTablesSeeder extends Seeder
{
    /**
     * Seed das tabelas base de produção: Countries e Tenants.
     * Entities e Groups não são criados aqui (ver DevelopmentBaseDataSeeder).
     */
    public function run(): void
    {
        $this->call(CountriesSeeder::class);
        $this->seedTenants();
    }

    private function seedTenants(): void
    {
        // Logo e ícone guardam o `subject` do evento do Azure (o mesmo valor que o webhook grava
        // depois de um upload), apontando para arquivos já enviados ao container público.
        $container = config('filesystems.disks.azure_public.container');
        $blob = fn (string $path) => "/blobServices/default/containers/{$container}/blobs/{$path}";

        $tenants = [
            [
                'name' => 'Nova Training',
                // TODO: trocar pelo dominio real; aparece no rodape do certificado (CertificateLayout::footerText)
                'domain' => 'nova-training.example.com',
                'dominant_color' => '#3366cc',
                'secondary_color' => '#6699ff',
                'is_default' => true,
                'logo' => $blob('tenants/1/logo_2026-10-22-12-22-20.png'),
                'icon' => $blob('tenants/1/icon_2026-10-22-12-22-23.png'),
            ],
            [
                'name' => 'Beta',
                // TODO: trocar pelo dominio real; aparece no rodape do certificado (CertificateLayout::footerText)
                'domain' => 'beta.example.com',
                'dominant_color' => '#339966',
                'secondary_color' => '#66cc99',
                'logo' => $blob('tenants/2/logo_2026-10-22-12-35-05.svg'),
                'icon' => $blob('tenants/2/icon_2026-10-22-12-35-06.svg'),
            ],
        ];

        foreach ($tenants as $tenant) {
            $model = Tenant::firstOrCreate(['name' => $tenant['name']], $tenant);

            // Tenant que já existia sem domínio/imagem recebe os valores; os que já tem não são trocados.
            $model->fill([
                'domain' => $model->domain ?: $tenant['domain'],
                'logo' => $model->logo ?: $tenant['logo'],
                'icon' => $model->icon ?: $tenant['icon'],
            ])->save();
        }

        $this->command->info('✓ Tenants seeded: ' . Tenant::count());
    }
}
