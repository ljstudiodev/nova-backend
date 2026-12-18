<?php

namespace Service;

use App\DTO\Service\User\UserWishListServiceDTO;
use App\Models\Course;
use App\Models\User;
use App\Models\UserWishList;
use App\Repositories\Contracts\User\UserWishListRepositoryInterface;
use App\Services\Implementation\User\UserWishListService;
use App\Validators\User\UserWishListValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserWishListServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_wish_list_and_default_paginate_qtd()
    {
        $wishLists = UserWishList::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($wishLists->take(10), 10, 10, 1);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishLists')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray([]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $k => $item) {
            $this->assertEquals($wishLists[$k]->user->id, $item['user']['id']);
            $this->assertEquals($wishLists[$k]->course->id, $item['course']['id']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $wishLists = UserWishList::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($wishLists->take(8), 10, 8, 1);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishLists')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray(['perPage' => 8]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_wish_lists_by_user_id_list()
    {
        $targetUser = User::factory()->create();
        $wishListFiltered = UserWishList::factory()->create(['user_id' => $targetUser->id]);
        UserWishList::factory()->create();

        $paginated = new LengthAwarePaginator([$wishListFiltered], 1, 10, 1);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishLists')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray(['user_id' => $targetUser->id]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($wishListFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_wish_lists_by_one_course_id_list()
    {
        $course = Course::factory()->create();
        $wishListFiltered = UserWishList::factory()->create(['course_id' => $course->id]);
        UserWishList::factory()->create();

        $paginated = new LengthAwarePaginator([$wishListFiltered], 1, 10, 1);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishLists')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray(['course_id' => $course->id]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($wishListFiltered->course->id, $json[0]['course']['id']);
    }

    #[Test]
    public function it_filters_wish_lists_by_multiple_course_id_list()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $wishList1 = UserWishList::factory()->create(['course_id' => $course1->id]);
        $wishList2 = UserWishList::factory()->create(['course_id' => $course2->id]);
        UserWishList::factory()->create();

        $paginated = new LengthAwarePaginator([$wishList1, $wishList2], 2, 10, 1);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishLists')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray(['course_id' => [$course1->id, $course2->id]]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($wishList1->course->id, $json[0]['course']['id']);
        $this->assertEquals($wishList2->course->id, $json[1]['course']['id']);
    }

    #[Test]
    public function it_fails_filters_wish_lists_by_invalid_course_id_list()
    {
        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldNotReceive('getWishLists');

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray(['course_id' => ['abc', 'def']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_fails_filters_wish_lists_by_invalid_order_column_list()
    {
        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldNotReceive('getWishLists');

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray(['orderColumn' => 'invalid_column']);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected order column is invalid.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_wish_list_find_by_id()
    {
        $wishList = UserWishList::factory()->create();

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishListById')
            ->once()
            ->andReturn($wishList);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $result = $service->show($wishList->id);

        $this->assertEquals($wishList->id, $result->id);
        $this->assertEquals($wishList->user->id, $result->user->id);
        $this->assertEquals($wishList->course->id, $result->course->id);
    }

    #[Test]
    public function it_returns_validation_exception_for_non_existent_wish_list_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishListById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_wish_list_and_returns_correct_structure()
    {
        $targetUser = User::factory()->create();
        $course = Course::factory()->create();
        $wishList = UserWishList::factory()->create();

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->andReturn($wishList);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray([
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ]);
        $result = $service->create($dto);

        $this->assertEquals($wishList->id, $result->id);
        $this->assertEquals($wishList->user->id, $result->user->id);
        $this->assertEquals($wishList->course->id, $result->course->id);
    }

    #[Test]
    public function it_validates_user_id_not_exists_create()
    {
        $course = Course::factory()->create();

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray([
            'user_id' => 99999,
            'course_id' => $course->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('user_id'));
        $service->create($dto);
    }

    #[Test]
    public function it_validates_course_id_not_exists_create()
    {
        $targetUser = User::factory()->create();

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray([
            'user_id' => $targetUser->id,
            'course_id' => 99999,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('course_id'));
        $service->create($dto);
    }

    #[Test]
    public function it_validates_user_id_and_course_id_already_taken_create()
    {
        $targetUser = User::factory()->create();
        $course = Course::factory()->create();
        UserWishList::factory()->create([
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ]);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $dto = UserWishListServiceDTO::fromArray([
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id has already been taken. (and 1 more error)');
        $service->create($dto);
    }

    #[Test]
    public function it_deletes_wish_list()
    {
        $wishList = UserWishList::factory()->create();

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('delete')->once();
        $repository->shouldReceive('getWishListById')->once()->andReturn($wishList);

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());
        $service->delete($wishList->id);
    }

    #[Test]
    public function it_validates_non_existent_id_on_delete()
    {
        $randomId = random_int(10000, 99999);

        $repository = Mockery::mock(UserWishListRepositoryInterface::class);
        $repository->shouldReceive('getWishListById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());
        $repository->shouldNotReceive('delete');

        $this->app->instance(UserWishListRepositoryInterface::class, $repository);

        $service = new UserWishListService($repository, new UserWishListValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->delete($randomId);
    }
}
