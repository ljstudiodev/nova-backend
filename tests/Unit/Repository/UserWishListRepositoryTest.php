<?php

namespace Repository;

use App\DTO\Repository\User\UserWishListRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\User;
use App\Models\UserWishList;
use App\Repositories\Implementation\User\UserWishListRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserWishListRepositoryTest extends TestCase
{
    private UserWishListRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(UserWishListRepository::class);
    }

    #[Test]
    public function it_creates_wish_list()
    {
        $targetUser = User::factory()->create();
        $course = Course::factory()->create();

        $dto = UserWishListRepositoryDTO::fromArray([
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ]);

        $wishList = $this->repository->create($dto);

        $this->assertInstanceOf(UserWishList::class, $wishList);
        $this->assertEquals($dto->user_id, $wishList->user->id);
        $this->assertEquals($dto->course_id, $wishList->course->id);
        $this->assertDatabaseHas('user_wish_lists', [
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ]);
    }

    #[Test]
    public function it_gets_wish_lists_by_user_id()
    {
        $targetUser = User::factory()->create();
        UserWishList::factory()->create(['user_id' => $targetUser->id]);
        UserWishList::factory()->create();
        UserWishList::factory()->create();

        $dto = UserWishListRepositoryDTO::fromArray(['user_id' => $targetUser->id]);

        $wishLists = $this->repository->getWishLists($dto);

        $this->assertEquals(1, $wishLists->total());
        $this->assertCount(1, $wishLists->items());
        $this->assertEquals($targetUser->id, $wishLists->first()->user->id);
    }

    #[Test]
    public function it_gets_wish_lists_by_one_course_id()
    {
        $course = Course::factory()->create();
        UserWishList::factory()->create(['course_id' => $course->id]);
        UserWishList::factory()->create();
        UserWishList::factory()->create();

        $dto = UserWishListRepositoryDTO::fromArray(['course_id' => $course->id]);

        $wishLists = $this->repository->getWishLists($dto);

        $this->assertEquals(1, $wishLists->total());
        $this->assertCount(1, $wishLists->items());
        $this->assertEquals($course->id, $wishLists->first()->course->id);
    }

    #[Test]
    public function it_gets_wish_lists_by_multiple_course_id()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        UserWishList::factory()->create(['course_id' => $course1->id]);
        UserWishList::factory()->create(['course_id' => $course2->id]);
        UserWishList::factory()->create(['course_id' => $course3->id]);

        $dto = UserWishListRepositoryDTO::fromArray(['course_id' => [$course1->id, $course2->id]]);

        $wishLists = $this->repository->getWishLists($dto);

        $this->assertEquals(2, $wishLists->total());
        $this->assertCount(2, $wishLists->items());
        $this->assertEquals($course1->id, $wishLists->first()->course->id);
        $this->assertEquals($course2->id, $wishLists->last()->course->id);
    }

    #[Test]
    public function it_gets_all_wish_lists_when_no_filter_with_paginate_set()
    {
        UserWishList::factory()->count(10)->create();

        $dto = UserWishListRepositoryDTO::fromArray(['perPage' => 5]);

        $wishLists = $this->repository->getWishLists($dto);

        $this->assertEquals(10, $wishLists->total());
        $this->assertCount(5, $wishLists->items());
    }

    #[Test]
    public function it_gets_all_wish_lists_when_no_filter_with_no_paginate_set()
    {
        UserWishList::factory()->count(15)->create();

        $dto = UserWishListRepositoryDTO::fromArray([]);

        $wishLists = $this->repository->getWishLists($dto);

        $this->assertEquals(15, $wishLists->total());
        $this->assertCount(10, $wishLists->items());
    }

    #[Test]
    public function it_gets_all_wish_lists_when_perpage_is_all()
    {
        UserWishList::factory()->count(12)->create();

        $dto = UserWishListRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getWishLists($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_wish_lists_with_order_column_and_order_direction_set()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $wishList1 = UserWishList::factory()->create(['user_id' => $user1->id]);
        $wishList2 = UserWishList::factory()->create(['user_id' => $user2->id]);
        $wishList3 = UserWishList::factory()->create(['user_id' => $user3->id]);

        $dto = UserWishListRepositoryDTO::fromArray([
            'orderColumn' => 'user_id',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $wishLists = $this->repository->getWishLists($dto);

        $this->assertEquals(3, $wishLists->total());
        $this->assertCount(3, $wishLists->items());
        $this->assertEquals($wishList3->user_id, $wishLists[0]->user_id);
        $this->assertEquals($wishList2->user_id, $wishLists[1]->user_id);
        $this->assertEquals($wishList1->user_id, $wishLists[2]->user_id);
    }

    #[Test]
    public function it_gets_wish_list_by_id()
    {
        $wishList = UserWishList::factory()->create();

        $found = $this->repository->getWishListById($wishList->id);

        $this->assertNotNull($found);
        $this->assertEquals($wishList->id, $found->id);
    }

    #[Test]
    public function it_deletes_wish_list()
    {
        $wishList = UserWishList::factory()->create();

        $this->repository->delete($wishList);

        $this->assertSoftDeleted('user_wish_lists', ['id' => $wishList->id]);
    }
}
