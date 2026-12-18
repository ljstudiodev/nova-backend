<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Tenant;

class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->company,
            'domain' => $this->faker->unique()->domainName(),
            'logo' => $this->faker->boolean() ? '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/tenants/1/logo_' . $this->faker->uuid . '.png' : null,
            'icon' => $this->faker->boolean() ? '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/tenants/1/icon_' . $this->faker->uuid . '.png' : null,
            'dominant_color' => $this->faker->hexColor,
            'secondary_color' => $this->faker->hexColor,
        ];
    }
}
