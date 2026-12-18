<?php

namespace Tests\Unit\Actions;

use App\Actions\Implementation\ResolveCourseSupervisorAction;
use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResolveCourseSupervisorActionTest extends TestCase
{
    private ResolveCourseSupervisorAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app()->make(ResolveCourseSupervisorAction::class);
    }

    #[Test]
    public function it_returns_the_manager_id_when_trainer_belongs_to_a_customer()
    {
        $customer = Customer::factory()->create();

        $manager = User::factory()->create(['customer_id' => $customer->id]);
        $manager->assignRole(RoleNames::MANAGER->value);

        User::factory()->create(['customer_id' => $customer->id]);

        $trainer = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $supervisorId = $this->action->execute($trainer);

        $this->assertEquals($manager->id, $supervisorId);
    }

    #[Test]
    public function it_returns_the_director_id_when_trainer_belongs_to_a_tenant()
    {
        $tenant = Tenant::factory()->create();

        $director = User::factory()->create(['tenant_id' => $tenant->id]);
        $director->assignRole(RoleNames::DIRECTOR->value);

        User::factory()->create(['tenant_id' => $tenant->id]);

        $trainer = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $supervisorId = $this->action->execute($trainer);

        $this->assertEquals($director->id, $supervisorId);
    }

    #[Test]
    public function it_prioritizes_customer_over_tenant_when_trainer_has_both()
    {
        $customer = Customer::factory()->create();
        $tenant = Tenant::factory()->create();

        $manager = User::factory()->create(['customer_id' => $customer->id]);
        $manager->assignRole(RoleNames::MANAGER->value);

        $director = User::factory()->create(['tenant_id' => $tenant->id]);
        $director->assignRole(RoleNames::DIRECTOR->value);

        $trainer = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => $tenant->id]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $supervisorId = $this->action->execute($trainer);

        $this->assertEquals($manager->id, $supervisorId);
        $this->assertNotEquals($director->id, $supervisorId);
    }

    #[Test]
    public function it_returns_null_when_customer_has_no_manager()
    {
        $customer = Customer::factory()->create();

        User::factory()->create(['customer_id' => $customer->id]);

        $trainer = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $supervisorId = $this->action->execute($trainer);

        $this->assertNull($supervisorId);
    }

    #[Test]
    public function it_returns_null_when_tenant_has_no_director()
    {
        $tenant = Tenant::factory()->create();

        User::factory()->create(['tenant_id' => $tenant->id]);

        $trainer = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $supervisorId = $this->action->execute($trainer);

        $this->assertNull($supervisorId);
    }

    #[Test]
    public function it_ignores_manager_from_a_different_customer()
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();

        User::factory()->create(['customer_id' => $otherCustomer->id])
            ->assignRole(RoleNames::MANAGER->value);

        $trainer = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $supervisorId = $this->action->execute($trainer);

        $this->assertNull($supervisorId);
    }
}
