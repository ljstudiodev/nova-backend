<?php

namespace Tests\Unit\Policy;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Director/Manager nao excluem (nem restauram) Admin/Developer, mesmo com o mesmo tenant/customer.
 */
class UserPolicyDeleteTest extends TestCase
{
    public static function protectedCombinations(): array
    {
        return [
            'director x admin' => [RoleNames::DIRECTOR->value, RoleNames::ADMIN->value],
            'director x developer' => [RoleNames::DIRECTOR->value, RoleNames::DEVELOPER->value],
            'manager x admin' => [RoleNames::MANAGER->value, RoleNames::ADMIN->value],
            'manager x developer' => [RoleNames::MANAGER->value, RoleNames::DEVELOPER->value],
        ];
    }

    #[Test]
    #[DataProvider('protectedCombinations')]
    public function it_denies_deleting_admin_and_developer_of_the_same_scope(string $actorRole, string $targetRole): void
    {
        $customer = Customer::factory()->create();
        $scope = ['tenant_id' => $customer->tenant_id, 'customer_id' => $customer->id];

        $actor = User::factory()->withRole($actorRole)->create($scope);
        $target = User::factory()->withRole($targetRole)->create($scope);

        $this->assertFalse((new UserPolicy())->delete($actor, $target));
    }

    #[Test]
    public function it_still_allows_a_director_to_delete_a_student_of_the_tenant(): void
    {
        $director = User::factory()->withRole(RoleNames::DIRECTOR->value)->create();
        $student = User::factory()->withRole(RoleNames::STUDENT->value)->create(['tenant_id' => $director->tenant_id]);

        $this->assertTrue((new UserPolicy())->delete($director, $student));
    }
}
