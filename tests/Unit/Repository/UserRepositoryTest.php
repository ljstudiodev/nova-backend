<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\User\UserCourseCompletedRepositoryDTO;
use App\DTO\Repository\User\UserCoursesRepositoryDTO;
use App\DTO\Repository\User\UserGroupsRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\DTO\Repository\User\UserSignatureRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\ExamAttempt;
use App\Models\Group;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\User;
use App\Models\UserSignature;
use App\Repositories\Implementation\User\UserRepository;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    private UserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(UserRepository::class);
    }

    #[Test]
    public function it_creates_user()
    {
        $dto = UserRepositoryDTO::fromArray([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => Hash::make('password'),
            'user_doc' => 'ABC123',
            'phone' => '11999999999',
            'customer_id' => Customer::factory()->create()->id
        ]);

        $user = $this->repository->create($dto);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals($dto->name, $user->name);
        $this->assertEquals($dto->email, $user->email);
        $this->assertEquals($dto->user_doc, $user->user_doc);
        $this->assertEquals($dto->phone, $user->phone);
        $this->assertEquals($dto->customer_id, $user->customer_id);
        $this->assertDatabaseHas('users', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_users_by_name()
    {
        User::factory()->create(['name' => 'Alpha User']);
        User::factory()->create(['name' => 'Beta User']);
        User::factory()->create(['name' => 'Gamma User']);

        $dtoUser = UserRepositoryDTO::fromArray([
            'name' => 'Alpha User',
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals('Alpha User', $users->first()->name);
    }

    #[Test]
    public function it_gets_users_by_email()
    {
        User::factory()->create(['email' => 'acme@example.com']);
        User::factory()->create(['email' => 'test@test.com']);
        User::factory()->create(['email' => 'another@test.com']);

        $dtoUser = UserRepositoryDTO::fromArray([
            'email' => 'acme@example.com',
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals('acme@example.com', $users->first()->email);
    }

    #[Test]
    public function it_gets_users_by_user_doc()
    {
        User::factory()->create(['user_doc' => 'ABC123']);
        User::factory()->create();
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'user_doc' => 'ABC123',
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals('ABC123', $users->first()->user_doc);
    }

    #[Test]
    public function it_gets_users_by_professional_register()
    {
        User::factory()->create(['professional_register' => 'ABC123']);
        User::factory()->create();
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'professional_register' => 'ABC123',
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals('ABC123', $users->first()->professional_register);
    }

    #[Test]
    public function it_gets_users_by_is_contact_public()
    {
        User::factory()->create(['is_contact_public' => true]);
        User::factory()->create();
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'is_contact_public' => true,
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertTrue((bool)$users->first()->user_doc);
    }

    #[Test]
    public function it_gets_users_by_phone()
    {
        User::factory()->create(['phone' => '11999999999']);
        User::factory()->create();
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'phone' => '11999999999',
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals('11999999999', $users->first()->phone);
    }

    #[Test]
    public function it_gets_users_by_one_customer_id()
    {
        $customer = Customer::factory()->create();
        User::factory()->create(['customer_id' => $customer->id]);
        User::factory()->create();
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'customer_id' => $customer->id,
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals($customer->name, $users->first()->customer->name);
    }

    #[Test]
    public function it_gets_users_by_multiple_customer_id()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        User::factory()->create(['customer_id' => $customer1->id]);
        User::factory()->create(['customer_id' => $customer2->id]);
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'customer_id' => [$customer1->id, $customer2->id],
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($customer1->name, $users->first()->customer->name);
        $this->assertEquals($customer2->name, $users->last()->customer->name);
    }

    #[Test]
    public function it_gets_users_by_one_course_id()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $user1->courses()->sync([$course1->id]);
        $user2->courses()->sync([$course1->id]);
        $user3->courses()->sync([$course2->id]);

        $dtoUser = UserRepositoryDTO::fromArray([
            'courses' => $course1->id,
        ]);

        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
        $this->assertEquals($user2->name, $users->last()->name);
    }

    #[Test]
    public function it_gets_users_by_multiple_courses_id()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $user1->courses()->sync([$course1->id]);
        $user2->courses()->sync([$course2->id]);
        $user3->courses()->sync([$course3->id]);

        $dtoUser = UserRepositoryDTO::fromArray([
            'courses' => [$course1->id, $course3->id],
        ]);

        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
        $this->assertEquals($user3->name, $users->last()->name);
    }

    #[Test]
    public function it_gets_users_by_one_group_id()
    {
        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $user1->groups()->sync([$group2->id]);
        $user2->groups()->sync([$group1->id]);
        $user3->groups()->sync([$group1->id]);

        $dtoUser = UserRepositoryDTO::fromArray([
            'groups' => $group2->id,
        ]);

        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
    }

    #[Test]
    public function it_gets_users_by_multiple_group_id()
    {
        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();
        $group3 = Group::factory()->create();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $user1->groups()->sync([$group2->id]);
        $user2->groups()->sync([$group1->id]);
        $user3->groups()->sync([$group3->id]);

        $dtoUser = UserRepositoryDTO::fromArray([
            'groups' => [$group2->id, $group1->id],
        ]);

        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
        $this->assertEquals($user2->name, $users->last()->name);
    }

    #[Test]
    public function it_gets_users_by_one_role_name()
    {
        $user = User::factory()->create();
        User::factory()->create();
        User::factory()->create();

        $user->assignRole(RoleNames::STUDENT->value);

        $dtoUser = UserRepositoryDTO::fromArray([
            'role' => RoleNames::STUDENT->value,
        ]);

        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals($user->name, $users->first()->name);
    }

    #[Test]
    public function it_gets_users_by_multiple_role_name()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        User::factory()->create();

        $user1->assignRole(RoleNames::STUDENT->value);
        $user2->assignRole(ROleNames::TRAINER->value);

        $dtoUser = UserRepositoryDTO::fromArray([
            'role' => [RoleNames::STUDENT->value, RoleNames::TRAINER->value],
        ]);

        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
        $this->assertEquals($user2->name, $users->last()->name);
    }

    #[Test]
    public function it_gets_users_by_created_at()
    {
        User::factory()->create(['created_at' => '2026-01-01']);
        $user1 = User::factory()->create(['created_at' => '2026-01-03']);
        $user2 = User::factory()->create(['created_at' => '2026-01-05']);

        $dtoUser = UserRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
        $this->assertEquals($user2->name, $users->last()->name);
    }

    #[Test]
    public function it_gets_users_by_updated_at()
    {
        User::factory()->create(['updated_at' => '2026-01-01']);
        $user1 = User::factory()->create(['updated_at' => '2026-01-03']);
        $user2 = User::factory()->create(['updated_at' => '2026-01-05']);

        $dtoUser = UserRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());
        $this->assertEquals($user1->name, $users->first()->name);
        $this->assertEquals($user2->name, $users->last()->name);
    }

    #[Test]
    public function it_gets_all_users_when_no_filter_with_paginate_set()
    {
        User::factory()->count(10)->create();

        $dtoUser = UserRepositoryDTO::fromArray(['perPage' => 5]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(10, $users->total());
        $this->assertCount(5, $users->items());
    }

    #[Test]
    public function it_gets_all_users_when_no_filter_with_no_paginate_set()
    {
        User::factory()->count(15)->create();

        $dtoUser = UserRepositoryDTO::fromArray([]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(15, $users->total());
        $this->assertCount(10, $users->items());
    }

    #[Test]
    public function it_gets_all_users_when_perpage_is_all()
    {
        User::factory()->count(12)->create();

        $dtoUser = UserRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);
        $result = $this->repository->getUsers($dtoUser);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_users_when_no_filter_with_order_column_and_order_direction_set()
    {
        $user1 = User::factory()->create(['name' => 'DeveloperC']);
        $user2 = User::factory()->create(['name' => 'DeveloperA']);
        $user3 = User::factory()->create(['name' => 'DeveloperB']);

        $dtoUser = UserRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(3, $users->total());
        $this->assertCount(3, $users->items());

        $this->assertEquals($user1->name, $users[0]->name);
        $this->assertEquals($user3->name, $users[1]->name);
        $this->assertEquals($user2->name, $users[2]->name);
    }

    #[Test]
    public function it_gets_user_by_id()
    {
        $user = User::factory()->create(['name' => 'Specific User']);

        $foundUser = $this->repository->getUserById($user->id);

        $this->assertNotNull($foundUser);
        $this->assertEquals('Specific User', $foundUser->name);
        $this->assertEquals($user->id, $foundUser->id);
    }

    #[Test]
    public function it_updates_user()
    {
        $oldCustomer = Customer::factory()->create();
        $newCustomer = Customer::factory()->create();

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => Hash::make('password'),
            'user_doc' => 'ABC123',
            'phone' => '11999999999',
            'customer_id' => $oldCustomer->id
        ]);

        $dto = UserRepositoryDTO::fromArray([
            'name' => 'New User',
            'email' => 'new@test.com',
            'password' => Hash::make('password'),
            'user_doc' => 'ABC1234',
            'phone' => '11999999988',
            'customer_id' => $newCustomer->id
        ]);

        $updatedUser = $this->repository->update($dto, $user);

        $this->assertEquals($dto->name, $updatedUser->name);
        $this->assertEquals($dto->email, $updatedUser->email);
        $this->assertEquals($dto->password, $updatedUser->password);
        $this->assertEquals($dto->user_doc, $updatedUser->user_doc);
        $this->assertEquals($dto->phone, $updatedUser->phone);
        $this->assertEquals($dto->customer_id, $updatedUser->customer_id);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $dto->name
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldCustomer = Customer::factory()->create();
        $newCustomer = Customer::factory()->create();

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => Hash::make('password'),
            'user_doc' => 'ABC123',
            'phone' => '11999999999',
            'customer_id' => $oldCustomer->id
        ]);

        $dto = UserRepositoryDTO::fromArray([
            'name' => 'New User',
            'email' => 'new@test.com',
            'customer_id' => $newCustomer->id,
        ]);

        $updatedUser = $this->repository->update($dto, $user);

        $this->assertEquals($dto->name, $updatedUser->name);
        $this->assertEquals($dto->email, $updatedUser->email);
        $this->assertEquals($user->password, $updatedUser->password);
        $this->assertEquals($user->user_doc, $updatedUser->user_doc);
        $this->assertEquals($user->phone, $updatedUser->phone);
        $this->assertEquals($dto->customer_id, $updatedUser->customer_id);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $dto->name
        ]);
    }

    #[Test]
    public function it_deletes_user()
    {
        $user = User::factory()->create();
        $userId = $user->id;

        $this->repository->delete($user);

        $this->assertSoftDeleted('users', ['id' => $userId]);
    }

    #[Test]
    public function it_hard_deletes_user_removing_the_row_for_good()
    {
        $user = User::factory()->create();
        $user->delete();
        $userId = $user->id;

        $this->repository->hardDelete($this->repository->getOnlyTrashedUsers($userId));

        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertNull(User::withTrashed()->find($userId));
    }

    #[Test]
    public function it_gets_only_trashed_users_by_id()
    {
        $user = User::factory()->create();
        $user->delete();

        $found = $this->repository->getOnlyTrashedUsers($user->id);

        $this->assertEquals($user->id, $found->id);
        $this->assertTrue($found->trashed());
    }

    #[Test]
    public function it_does_not_find_an_active_user_when_getting_only_trashed_users()
    {
        $user = User::factory()->create();

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->getOnlyTrashedUsers($user->id);
    }

    #[Test]
    public function it_does_not_find_an_unknown_user_when_getting_only_trashed_users()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->getOnlyTrashedUsers(999999);
    }

    #[Test]
    public function it_syncs_users_groups(){
        $user = User::factory()->create();
        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();
        $group3 = Group::factory()->create();

        $dto = UserGroupsRepositoryDTO::fromArray([$group1->id, $group2->id, $group3->id]);

        $this->repository->syncUserGroups($user, $dto);

        $this->assertDatabaseHas('user_has_groups', [
            'user_id'  => $user->id,
            'group_id'=> $group1->id,
        ]);

        $this->assertDatabaseHas('user_has_groups', [
            'user_id'  => $user->id,
            'group_id'=> $group2->id,
        ]);

        $this->assertDatabaseHas('user_has_groups', [
            'user_id'  => $user->id,
            'group_id'=> $group3->id,
        ]);

        $this->assertDatabaseCount('user_has_groups', 3);
    }

    #[Test]
    public function it_creates_user_and_assign_role(){
        $user = User::factory()->create();
        $dto = UserRolesRepositoryDTO::fromArray(RoleNames::ADMIN->value);

        $this->repository->createUserRoles($user, $dto);
        $this->assertTrue($user->hasRole(RoleNames::ADMIN));
    }

    #[Test]
    public function it_syncs_user_roles(){
        $user = User::factory()->create();
        $user->assignRole(RoleNames::ADMIN);
        $dto = UserRolesRepositoryDTO::fromArray(RoleNames::STUDENT->value);

        $this->repository->syncUserRoles($user, $dto);
        $this->assertTrue($user->hasRole(RoleNames::STUDENT));
    }

    #[Test]
    public function it_sync_user_courses(){
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $dto = UserCoursesRepositoryDTO::fromArray([
            [
                'course_id'    => $course1->id,
                'completed_at' => null,
            ],
            [
                'course_id'    => $course2->id,
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ],
            [
                'course_id'    => $course3->id,
                'completed_at' => null,
            ],
        ]);

        $this->repository->syncUserCourses($user, $dto);

        $this->assertDatabaseHas('user_has_courses', [
            'user_id'      => $user->id,
            'course_id'    => $course1->id,
            'completed_at' => null,
        ]);

        $this->assertNotNull(
            \Illuminate\Support\Facades\DB::table('user_has_courses')
                ->where('user_id', $user->id)
                ->where('course_id', $course2->id)
                ->whereNotNull('completed_at')
                ->first()
        );

        $this->assertDatabaseHas('user_has_courses', [
            'user_id'      => $user->id,
            'course_id'    => $course3->id,
            'completed_at' => null,
        ]);

        $this->assertDatabaseCount('user_has_courses', 3);
    }

    #[Test]
    public function it_gets_user_by_voucher()
    {
        $vendor = User::factory()->create(['voucher' => 'VOUCHER123']);
        User::factory()->create(['voucher' => 'OTHER456']);

        $found = $this->repository->getUserByVoucher('VOUCHER123');

        $this->assertNotNull($found);
        $this->assertEquals($vendor->id, $found->id);
        $this->assertEquals('VOUCHER123', $found->voucher);
    }

    #[Test]
    public function it_returns_null_for_nonexistent_voucher()
    {
        User::factory()->create(['voucher' => 'EXISTING']);

        $found = $this->repository->getUserByVoucher('NONEXISTENT');

        $this->assertNull($found);
    }

    #[Test]
    public function it_syncs_user_courses_with_vendor_id()
    {
        $vendor  = User::factory()->create();
        $user    = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $dto = UserCoursesRepositoryDTO::fromArray([
            [
                'course_id'    => $course1->id,
                'completed_at' => null,
                'vendor_id'    => $vendor->id,
            ],
            [
                'course_id'    => $course2->id,
                'completed_at' => now()->format('Y-m-d H:i:s'),
                'vendor_id'    => null,
            ],
        ]);

        $this->repository->syncUserCourses($user, $dto);

        $this->assertDatabaseHas('user_has_courses', [
            'user_id'   => $user->id,
            'course_id' => $course1->id,
            'vendor_id' => $vendor->id,
        ]);

        $this->assertDatabaseHas('user_has_courses', [
            'user_id'   => $user->id,
            'course_id' => $course2->id,
            'vendor_id' => null,
        ]);
    }

    #[Test]
    public function it_gets_user_by_id_with_courses_including_vendor()
    {
        $vendor = User::factory()->create(['name' => 'Vendor User', 'email' => 'vendor@test.com']);
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, [
            'completed_at' => null,
            'vendor_id'    => $vendor->id,
        ]);

        $foundUser = $this->repository->getUserById($user->id);

        $this->assertNotNull($foundUser);
        $this->assertTrue($foundUser->relationLoaded('courses'));

        $pivotCourse = $foundUser->courses->first();
        $this->assertNotNull($pivotCourse);
        $this->assertEquals($course->id, $pivotCourse->id);

        $pivotVendor = $pivotCourse->pivot->vendor;
        $this->assertNotNull($pivotVendor);
        $this->assertEquals($vendor->id, $pivotVendor->id);
        $this->assertEquals('Vendor User', $pivotVendor->name);
        $this->assertEquals('vendor@test.com', $pivotVendor->email);
    }

    #[Test]
    public function it_gets_user_by_id_with_courses_where_vendor_is_null()
    {
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, [
            'completed_at' => null,
        ]);

        $foundUser = $this->repository->getUserById($user->id);

        $this->assertNotNull($foundUser);
        $pivotCourse = $foundUser->courses->first();
        $this->assertNull($pivotCourse->pivot->vendor_id);
        $this->assertNull($pivotCourse->pivot->getRelationValue('vendor'));
    }

    #[Test]
    public function it_gets_user_by_id_with_multiple_courses_batch_loads_vendors()
    {
        $vendor1 = User::factory()->create();
        $vendor2 = User::factory()->create();
        $user    = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => null,  'vendor_id' => $vendor1->id],
            $course2->id => ['completed_at' => now(), 'vendor_id' => $vendor2->id],
            $course3->id => ['completed_at' => null,  'vendor_id' => null],
        ]);

        $foundUser = $this->repository->getUserById($user->id);

        $this->assertEquals(3, $foundUser->courses->count());

        $pivots = $foundUser->courses->mapWithKeys(function ($course) {
            return [$course->id => $course->pivot->vendor];
        });

        $this->assertEquals($vendor1->id, $pivots[$course1->id]->id);
        $this->assertEquals($vendor2->id, $pivots[$course2->id]->id);
        $this->assertNull($pivots[$course3->id]);
    }

    #[Test]
    public function it_creates_user_signature()
    {
        $user      = User::factory()->create();
        $signature = 'data:image/png;base64,' . base64_encode(str_repeat('x', 100));

        $dto = UserSignatureRepositoryDTO::fromArray(['signature' => $signature]);
        $this->repository->syncUserSignature($user, $dto);

        $this->assertDatabaseHas('user_signatures', [
            'user_id'   => $user->id,
            'signature' => $signature,
        ]);
    }

    #[Test]
    public function it_updates_existing_user_signature()
    {
        $user             = User::factory()->create();
        $firstSignature   = 'data:image/png;base64,' . base64_encode(str_repeat('a', 100));
        $secondSignature  = 'data:image/jpeg;base64,' . base64_encode(str_repeat('b', 100));

        $this->repository->syncUserSignature($user, UserSignatureRepositoryDTO::fromArray(['signature' => $firstSignature]));
        $this->repository->syncUserSignature($user, UserSignatureRepositoryDTO::fromArray(['signature' => $secondSignature]));

        $this->assertDatabaseCount('user_signatures', 1);
        $this->assertDatabaseHas('user_signatures', [
            'user_id'   => $user->id,
            'signature' => $secondSignature,
        ]);
    }

    #[Test]
    public function it_associates_signature_with_user_via_relationship()
    {
        $user      = User::factory()->create();
        $signature = 'data:image/png;base64,' . base64_encode(str_repeat('x', 100));

        $dto = UserSignatureRepositoryDTO::fromArray(['signature' => $signature]);
        $this->repository->syncUserSignature($user, $dto);

        $user->refresh();

        $this->assertNotNull($user->signature);
        $this->assertInstanceOf(UserSignature::class, $user->signature);
        $this->assertEquals($signature, $user->signature->signature);
        $this->assertEquals($user->id, $user->signature->user_id);
    }

    #[Test]
    public function it_gets_users_by_one_tenant_id()
    {
        $tenant = Tenant::factory()->create();
        User::factory()->create(['tenant_id' => $tenant->id]);
        User::factory()->create();
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray(['tenant_id' => $tenant->id]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals($tenant->id, $users->first()->tenant_id);
    }

    #[Test]
    public function it_gets_users_by_multiple_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        User::factory()->create(['tenant_id' => $tenant1->id]);
        User::factory()->create(['tenant_id' => $tenant2->id]);
        User::factory()->create();

        $dtoUser = UserRepositoryDTO::fromArray(['tenant_id' => [$tenant1->id, $tenant2->id]]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(2, $users->total());
        $this->assertCount(2, $users->items());

        $tenantIds = $users->pluck('tenant_id')->all();
        $this->assertContains($tenant1->id, $tenantIds);
        $this->assertContains($tenant2->id, $tenantIds);
    }

    #[Test]
    public function it_gets_users_by_instructor_id()
    {
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        $course1 = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $course2 = Course::factory()->create(['instructor_id' => $instructor2->id]);

        $student1 = User::factory()->create();
        $student2 = User::factory()->create();
        $student1->courses()->sync([$course1->id]);
        $student2->courses()->sync([$course2->id]);

        $dtoUser = UserRepositoryDTO::fromArray(['instructor_id' => $instructor1->id]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(1, $users->total());
        $this->assertCount(1, $users->items());
        $this->assertEquals($student1->id, $users->first()->id);
    }

    #[Test]
    public function it_gets_no_users_for_instructor_without_students()
    {
        $instructor = User::factory()->create();
        Course::factory()->create(['instructor_id' => $instructor->id]);

        $otherCourse = Course::factory()->create();
        $otherStudent = User::factory()->create();
        $otherStudent->courses()->sync([$otherCourse->id]);

        $dtoUser = UserRepositoryDTO::fromArray(['instructor_id' => $instructor->id]);
        $users = $this->repository->getUsers($dtoUser);

        $this->assertEquals(0, $users->total());
    }

    #[Test]
    public function it_marks_course_completed()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, [
            'completed_at' => null,
        ]);

        $this->repository->markCourseCompleted($user, UserCourseCompletedRepositoryDTO::fromArray([
            ['course_id' => $course->id],
        ]));

        $this->assertNotNull(
            \Illuminate\Support\Facades\DB::table('user_has_courses')
                ->where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->value('completed_at')
        );
    }

    #[Test]
    public function it_marks_course_completed_without_detaching_or_changing_other_courses()
    {
        $user = User::factory()->create();
        $courseToComplete = Course::factory()->create();
        $otherCourse = Course::factory()->create();

        $user->courses()->attach([
            $courseToComplete->id => ['completed_at' => null],
            $otherCourse->id => ['completed_at' => null],
        ]);

        $this->repository->markCourseCompleted($user, UserCourseCompletedRepositoryDTO::fromArray([
            ['course_id' => $courseToComplete->id],
        ]));

        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $user->id,
            'course_id' => $otherCourse->id,
            'completed_at' => null,
        ]);
        $this->assertDatabaseCount('user_has_courses', 2);
    }

    #[Test]
    public function it_marks_a_single_course_completed()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, [
            'completed_at' => null,
        ]);

        $this->repository->markCourseCompleted($user, UserCourseCompletedRepositoryDTO::fromArray([
            ['course_id' => $course->id],
        ]));

        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
    }

    #[Test]
    public function it_marks_multiple_courses_completed_in_a_single_call()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => null],
        ]);

        $this->repository->markCourseCompleted($user, UserCourseCompletedRepositoryDTO::fromArray([
            ['course_id' => $course1->id],
            ['course_id' => $course2->id],
        ]));

        $this->assertNotNull(
            \Illuminate\Support\Facades\DB::table('user_has_courses')
                ->where('user_id', $user->id)
                ->where('course_id', $course1->id)
                ->value('completed_at')
        );
        $this->assertNotNull(
            \Illuminate\Support\Facades\DB::table('user_has_courses')
                ->where('user_id', $user->id)
                ->where('course_id', $course2->id)
                ->value('completed_at')
        );
    }

    #[Test]
    public function it_allows_different_users_to_have_independent_signatures()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $sig1  = 'data:image/png;base64,' . base64_encode(str_repeat('a', 50));
        $sig2  = 'data:image/png;base64,' . base64_encode(str_repeat('b', 50));

        $this->repository->syncUserSignature($user1, UserSignatureRepositoryDTO::fromArray(['signature' => $sig1]));
        $this->repository->syncUserSignature($user2, UserSignatureRepositoryDTO::fromArray(['signature' => $sig2]));

        $this->assertDatabaseCount('user_signatures', 2);
        $this->assertEquals($sig1, $user1->fresh()->signature->signature);
        $this->assertEquals($sig2, $user2->fresh()->signature->signature);
    }

    #[Test]
    public function it_gets_user_courses_completed()
    {
        $user = User::factory()->create();
        $completedCourse = Course::factory()->create();
        $incompleteCourse = Course::factory()->create();

        $user->courses()->attach($completedCourse->id, ['completed_at' => now()]);
        $user->courses()->attach($incompleteCourse->id, ['completed_at' => null]);

        $completed = $this->repository->getUserCoursesCompleted($user);

        $this->assertCount(1, $completed);
        $this->assertEquals($completedCourse->id, $completed->first()->id);
    }

    #[Test]
    public function it_returns_empty_collection_when_user_has_no_courses_completed()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $user->courses()->attach($course->id, ['completed_at' => null]);

        $completed = $this->repository->getUserCoursesCompleted($user);

        $this->assertCount(0, $completed);
    }

    #[Test]
    public function it_gets_user_trails_completed()
    {
        $user = User::factory()->create();
        Trail::factory()->create(['created_by' => $user->id, 'completed_at' => now()]);
        Trail::factory()->create(['created_by' => $user->id, 'completed_at' => null]);

        $completed = $this->repository->getUserTrailsCompleted($user);

        $this->assertCount(1, $completed);
    }

    #[Test]
    public function it_gets_user_exam_attempt_passed()
    {
        $user = User::factory()->create();
        ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => true]);
        ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => false]);

        $passed = $this->repository->getUserExamAttemptPassed($user);

        $this->assertCount(1, $passed);
    }

    #[Test]
    public function it_returns_empty_collection_when_user_has_no_exam_attempt_passed()
    {
        $user = User::factory()->create();
        ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => false]);

        $passed = $this->repository->getUserExamAttemptPassed($user);

        $this->assertCount(0, $passed);
    }
}
