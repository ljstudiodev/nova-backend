<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'user_doc' => $this->faker->numerify('###.###.###-##'),
            'phone' => $this->faker->numerify('11#########'),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * tenant_id/customer_id coerentes com a role:
     * Developer sem regra; Admin nunca; Director so tenant; Manager tenant + customer (do mesmo tenant);
     * Trainer e Student tenant (customer opcional, fica vazio).
     */
    protected function hierarchyFor(string $roleName): array
    {
        return match ($roleName) {
            RoleNames::DIRECTOR->value,
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value => ['tenant_id' => Tenant::factory()],
            RoleNames::MANAGER->value => [
                'customer_id' => Customer::factory(),
                'tenant_id' => fn (array $attributes) => Customer::find($attributes['customer_id'])->tenant_id,
            ],
            default => [],
        };
    }

    /**
     * Cria o usuario ja com a role (todo usuario real tem uma; as policies de hierarquia dependem disso).
     */
    public function withRole(string $roleName): static
    {
        return $this->state(fn () => $this->hierarchyFor($roleName))->afterCreating(function (User $user) use ($roleName) {
            $user->roles()->attach(Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']));
        });
    }
}
