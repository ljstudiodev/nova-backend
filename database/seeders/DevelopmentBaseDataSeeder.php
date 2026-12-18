<?php

namespace Database\Seeders;

use App\Models\Entity;
use App\Models\Group;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Entities e Groups de exemplo, usados apenas em desenvolvimento/testes.
 * Não é chamado pelo DatabaseSeeder (produção).
 */
class DevelopmentBaseDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->copyAssetsToStorage();
        $this->seedEntities();
        $this->seedGroups();
    }

    /**
     * Copia os logos de seed para o storage público.
     */
    private function copyAssetsToStorage(): void
    {
        Storage::disk('public')->makeDirectory('logos');

        $logosPath = database_path('seeders/assets/logos');
        if (File::isDirectory($logosPath)) {
            foreach (File::files($logosPath) as $file) {
                $destination = 'logos/' . $file->getFilename();
                if (!Storage::disk('public')->exists($destination)) {
                    Storage::disk('public')->put($destination, File::get($file->getPathname()));
                }
            }
        }

        $this->command->info('✓ Assets copiados para storage/app/public');
    }

    private function seedEntities(): void
    {
        $entities = [
            [
                'name' => 'Área 1',
                'logo' => 'logos/area-1.png',
                'dominant_color' => '#1a73e8',
                'secondary_color' => '#4285f4',
            ],
            [
                'name' => 'Área 2',
                'logo' => 'logos/area-2.png',
                'dominant_color' => '#34a853',
                'secondary_color' => '#0f9d58',
            ],
            [
                'name' => 'Área 3',
                'logo' => 'logos/area-3.png',
                'dominant_color' => '#fbbc04',
                'secondary_color' => '#f9ab00',
            ],
            [
                'name' => 'Área 4',
                'logo' => 'logos/area-4.png',
                'dominant_color' => '#ea4335',
                'secondary_color' => '#db4437',
            ],
            [
                'name' => 'Área 5',
                'logo' => 'logos/area-5.png',
                'dominant_color' => '#9c27b0',
                'secondary_color' => '#7b1fa2',
            ],
        ];

        foreach ($entities as $entity) {
            Entity::firstOrCreate(['name' => $entity['name']], $entity);
        }

        $this->command->info('✓ Entities seeded: ' . Entity::count());
    }

    private function seedGroups(): void
    {
        $groups = [
            ['name' => 'Grupo 1'],
            ['name' => 'Grupo 2'],
            ['name' => 'Grupo 3'],
            ['name' => 'Grupo 4'],
            ['name' => 'Grupo 5'],
        ];

        foreach ($groups as $group) {
            Group::firstOrCreate($group);
        }

        $this->command->info('✓ Groups seeded: ' . Group::count());
    }
}
