<?php

namespace Tests;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite'){
            throw new \RuntimeException('Unsupported database ' . config('database.default') . ' connection');
        }
    }

    protected function afterRefreshingDatabase(): void
    {
        $this->seed(\Database\Seeders\TestingSeeder::class);
    }

    protected function connectionsToTransact(): array
    {
        return ['sqlite'];
    }

    protected function authenticatedUser(string $roleName = RoleNames::DEVELOPER->value, array $overrides = [])
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']);
        $attributes = [];

        // Trainer/Student ficam sem tenant aqui de proposito: varios testes de escopo (dashboard, cursos)
        // dependem do "Trainer sem tenant". Quem precisar do tenant passa o proprio usuario.
        if ($roleName === RoleNames::DIRECTOR->value){
            $attributes['tenant_id'] = Tenant::factory()->create()->id;
        }

        if ($roleName === RoleNames::MANAGER->value){
            $customer = Customer::factory()->create();
            $attributes['customer_id'] = $customer->id;
            $attributes['tenant_id'] = $customer->tenant_id;
        }

        // As listagens de Course/Node/Lesson exigem tenant default existente para quem nao e Admin/Developer.
        // Trainer continua sem tenant de proposito (ver comentario acima); quem precisar passa em $overrides.
        if (!in_array($roleName, [RoleNames::ADMIN->value, RoleNames::DEVELOPER->value], true)) {
            $defaultTenant = Tenant::where('is_default', true)->first()
                ?? Tenant::factory()->create(['is_default' => true]);

            if ($roleName === RoleNames::STUDENT->value) {
                $attributes['tenant_id'] = $defaultTenant->id;
            }
        }

        $attributes = array_merge($attributes, $overrides);

        $user = User::factory()->create($attributes);
        $user->roles()->attach($role);
        return $user;
    }

    protected function missingRequiredField($field){
        $field = str_replace('_', ' ', $field);
        return "The $field field is required.";
    }

    protected function invalidFieldMessage($field){
        $field = str_replace('_', ' ', $field);
        return "The selected $field is invalid.";
    }

    protected function prohibitedFieldMessage($field){
        $field = str_replace('_', ' ', $field);
        return "The $field field is prohibited.";
    }

    protected function missingFieldMessage($field){
        $field = str_replace('_', ' ', $field);
        return "The $field field must be missing.";
    }

    protected function alreadyTakenFieldMessage($field){
        $field = str_replace('_', ' ', $field);
        return "The $field has already been taken.";
    }

    protected function invalidFileTypeMessage($field, $types){
        $field = str_replace('_', ' ', $field);
        $types = implode(', ', $types);
        return "The $field field must be a file of type: $types.";
    }

    protected function invalidFileSizeMessage($field, $megabites){
        $field = str_replace('_', ' ', $field);
        $kilobites = $megabites * 1024;
        return "The $field field must not be greater than $kilobites kilobytes.";
    }

    protected function invalidProhibitedMessage($field){
        $field = str_replace('_', ' ', $field);
        return "The $field field is prohibited.";
    }

    /*protected function tearDown(): void
    {
        Mockery::close();

        foreach ($this->connectionsToTransact() as $name) {
            $connection = DB::connection($name);

            if ($connection){
                while ($connection->transactionLevel()) {
                    $connection->rollBack();
                }
            }

            $pdo = $connection->getPdo();

            if ($pdo && $pdo->inTransaction()){
                while ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }
        }

        parent::tearDown();
    }*/
}
