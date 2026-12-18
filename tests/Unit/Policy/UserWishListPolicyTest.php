<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\UserWishList;
use App\Policies\UserWishListPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserWishListPolicyTest extends TestCase
{
    private UserWishListPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new UserWishListPolicy();
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $wishList = UserWishList::factory()->create();
        $this->assertTrue($this->policy->show($user, $wishList));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_show_for_own_wish_list(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $wishList = UserWishList::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $wishList));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_show_for_other_wish_list(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $wishList = UserWishList::factory()->create();
        $this->assertFalse($this->policy->show($user, $wishList));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $wishList = UserWishList::factory()->create();
        $this->assertTrue($this->policy->delete($user, $wishList));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_delete_for_own_wish_list(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $wishList = UserWishList::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $wishList));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_delete_for_other_wish_list(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $wishList = UserWishList::factory()->create();
        $this->assertFalse($this->policy->delete($user, $wishList));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function ownershipRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }
}
