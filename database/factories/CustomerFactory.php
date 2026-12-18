<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'company_alias' => $this->faker->company,
            'company_name' => $this->faker->company,
            'company_doc' => $this->faker->numerify('##.###.###/####-##'),
            'phone' => $this->faker->phoneNumber,
            'site' => $this->faker->url,
            'country_id' => Country::factory(),
            'state' => $this->faker->state,
            'city' => $this->faker->city,
            'zipcode' => $this->faker->postcode,
            'address' => $this->faker->address,
        ];
    }
}