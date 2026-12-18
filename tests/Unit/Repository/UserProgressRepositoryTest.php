<?php

namespace Repository;

use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserProgress;
use App\Repositories\Implementation\User\UserProgressRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressRepositoryTest extends TestCase
{
    private UserProgressRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(UserProgressRepository::class);
    }

    #[Test]
    public function it_creates_user_progress()
    {
        $dto = UserProgressRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_completed' => true,
            'completed_at' => now()->format('Y-m-d H:i:s'),
        ]);

        $userProgress = $this->repository->create($dto);

        $this->assertInstanceOf(UserProgress::class, $userProgress);
        $this->assertEquals($dto->lesson_id, $userProgress->lesson->id);
        $this->assertEquals($dto->user_id, $userProgress->user->id);
        $this->assertEquals($dto->is_completed, $userProgress->is_completed);
        $this->assertEquals(\Carbon\Carbon::parse($dto->completed_at), $userProgress->completed_at);
        $this->assertDatabaseHas('user_progress', ['user_id' => $dto->user_id]);
    }

    #[Test]
    public function it_gets_user_progress_by_one_user_id()
    {
        $user = User::factory()->create();

        UserProgress::factory()->create(['user_id' => $user->id]);
        UserProgress::factory()->create();
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray([
            'user_id' => $user->id,
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($user->id, $result->first()->user->id);
    }

    #[Test]
    public function it_gets_user_progress_by_multiple_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        UserProgress::factory()->create(['user_id' => $user1->id]);
        UserProgress::factory()->create(['user_id' => $user2->id]);
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray([
            'user_id' => [$user1->id, $user2->id],
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertEquals($user1->id, $result->first()->user->id);
        $this->assertEquals($user2->id, $result->last()->user->id);
    }

    #[Test]
    public function it_gets_user_progress_by_one_lesson_id()
    {
        $lesson = Lesson::factory()->create();
        UserProgress::factory()->create(['lesson_id' => $lesson->id]);
        UserProgress::factory()->create();
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray([
            'lesson_id' => $lesson->id,
        ]);

        $userProgresss = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $userProgresss->total());
        $this->assertCount(1, $userProgresss->items());
        $this->assertEquals($lesson->id, $userProgresss->first()->lesson->id);
    }

    #[Test]
    public function it_gets_user_progress_by_multiple_lesson_id()
    {
        $lesson1 = Lesson::factory()->create(['id' => 99]);
        $lesson2 = Lesson::factory()->create(['id' => 100]);

        UserProgress::factory()->create(['lesson_id' => $lesson1->id]);
        UserProgress::factory()->create(['lesson_id' => $lesson2->id]);
        UserProgress::factory()->create(['lesson_id' => 101]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'lesson_id' => [$lesson1->id, $lesson2->id],
        ]);

        $userProgresss = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $userProgresss->total());
        $this->assertCount(2, $userProgresss->items());
        $this->assertEquals($lesson1->id, $userProgresss->first()->lesson->id);
        $this->assertEquals($lesson2->id, $userProgresss->last()->lesson->id);
    }

    #[Test]
    public function it_gets_user_progress_by_is_completed()
    {
        UserProgress::factory()->create(['is_completed' => true]);
        UserProgress::factory()->create(['is_completed' => false]);
        UserProgress::factory()->create(['is_completed' => false]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'is_completed' => true,
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertTrue((bool)$result->first()->is_completed);
    }

    #[Test]
    public function it_gets_user_progress_by_completed_at_range()
    {
        $date1 = '2026-01-01';
        $date2 = '2026-01-02';
        $date3 = '2026-01-03';
        UserProgress::factory()->create(['completed_at' => $date1]);
        UserProgress::factory()->create(['completed_at' => $date2]);
        UserProgress::factory()->create(['completed_at' => $date3]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'completed_at' => [$date1, $date3],
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertEquals(\Carbon\Carbon::parse($date1), $result->first()->completed_at);
        $this->assertEquals(\Carbon\Carbon::parse($date2), $result->last()->completed_at);
    }

    #[Test]
    public function it_gets_user_progress_by_created_at_range()
    {
        UserProgress::factory()->create(['created_at' => '2026-01-01']);
        $userProgress1 = UserProgress::factory()->create(['created_at' => '2026-01-03']);
        $userProgress2 = UserProgress::factory()->create(['created_at' => '2026-01-05']);

        $dto = UserProgressRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertEquals($userProgress1->id, $result->first()->id);
        $this->assertEquals($userProgress2->id, $result->last()->id);
    }

    #[Test]
    public function it_gets_user_progress_by_updated_at_range()
    {
        UserProgress::factory()->create(['updated_at' => '2026-01-01']);
        $userProgress1 = UserProgress::factory()->create(['updated_at' => '2026-01-03']);
        $userProgress2 = UserProgress::factory()->create(['updated_at' => '2026-01-05']);

        $dto = UserProgressRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertEquals($userProgress1->id, $result->first()->id);
        $this->assertEquals($userProgress2->id, $result->last()->id);
    }

    #[Test]
    public function it_gets_all_user_progress_when_no_filter_with_paginate_set()
    {
        UserProgress::factory()->count(10)->create();

        $dto = UserProgressRepositoryDTO::fromArray(['perPage' => 5]);

        $userProgresss = $this->repository->getUserProgresses($dto);

        $this->assertEquals(10, $userProgresss->total());
        $this->assertCount(5, $userProgresss->items());
    }

    #[Test]
    public function it_gets_all_user_progress_when_no_filter_with_no_paginate_set()
    {
        UserProgress::factory()->count(15)->create();

        $dto = UserProgressRepositoryDTO::fromArray([]);

        $userProgresss = $this->repository->getUserProgresses($dto);

        $this->assertEquals(15, $userProgresss->total());
        $this->assertCount(10, $userProgresss->items());
    }

    #[Test]
    public function it_gets_all_user_progress_when_perpage_is_all()
    {
        UserProgress::factory()->count(12)->create();

        $dto = UserProgressRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_user_progress_when_no_filter_with_order_column_and_order_direction_set()
    {
        $userProgress1 = UserProgress::factory()->create(['id' => 1]);
        $userProgress2 = UserProgress::factory()->create(['id' => 3]);
        $userProgress3 = UserProgress::factory()->create(['id' => 2]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $userProgresss = $this->repository->getUserProgresses($dto);

        $this->assertEquals(3, $userProgresss->total());
        $this->assertCount(3, $userProgresss->items());
        $this->assertEquals($userProgress1->name, $userProgresss[0]->name);
        $this->assertEquals($userProgress3->name, $userProgresss[1]->name);
        $this->assertEquals($userProgress2->name, $userProgresss[2]->name);
    }

    #[Test]
    public function it_gets_user_progress_by_id()
    {
        $userProgress = UserProgress::factory()->create();

        $foundUserProgress = $this->repository->getUserProgressById($userProgress->id);

        $this->assertNotNull($foundUserProgress);
        $this->assertEquals($userProgress->id, $foundUserProgress->id);
    }

    #[Test]
    public function it_updates_user_progress()
    {
        $oldUserProgress = UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_completed' => false,
            'completed_at' => now()->format('Y-m-d H:i:s'),
        ]);

        $updatedUserProgress = $this->repository->update($dto, $oldUserProgress);

        $this->assertInstanceOf(UserProgress::class, $updatedUserProgress);
        $this->assertEquals($dto->user_id, $updatedUserProgress->user_id);
        $this->assertEquals($dto->lesson_id, $updatedUserProgress->lesson->id);
        $this->assertEquals($dto->is_completed, $updatedUserProgress->is_completed);
        $this->assertEquals(\Carbon\Carbon::parse($dto->completed_at), $updatedUserProgress->completed_at);
        $this->assertDatabaseHas('user_progress', ['user_id' => $dto->user_id]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();

        $userProgress = UserProgress::factory()->create([
            'lesson_id' => Lesson::factory()->create()->id,
            'user_id' => $oldUser->id,
        ]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'user_id' => $newUser->id,
        ]);

        $updatedUserProgress = $this->repository->update($dto, $userProgress);

        $this->assertInstanceOf(UserProgress::class, $updatedUserProgress);
        $this->assertEquals($dto->user_id, $updatedUserProgress->user->id);
        $this->assertDatabaseHas('user_progress', ['user_id' => $dto->user_id]);
    }

    #[Test]
    public function it_gets_user_progress_by_one_customer_id()
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create(['customer_id' => $customer->id]);

        UserProgress::factory()->create(['user_id' => $user->id]);
        UserProgress::factory()->create();
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['customer_id' => $customer->id]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($customer->id, $result->first()->user->customer_id);
    }

    #[Test]
    public function it_gets_user_progress_by_multiple_customer_id()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        $user1 = User::factory()->create(['customer_id' => $customer1->id]);
        $user2 = User::factory()->create(['customer_id' => $customer2->id]);

        UserProgress::factory()->create(['user_id' => $user1->id]);
        UserProgress::factory()->create(['user_id' => $user2->id]);
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['customer_id' => [$customer1->id, $customer2->id]]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());

        $customerIds = $result->pluck('user.customer_id')->all();
        $this->assertContains($customer1->id, $customerIds);
        $this->assertContains($customer2->id, $customerIds);
    }

    #[Test]
    public function it_gets_user_progress_by_one_tenant_id()
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        UserProgress::factory()->create(['user_id' => $user->id]);
        UserProgress::factory()->create();
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['tenant_id' => $tenant->id]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($tenant->id, $result->first()->user->tenant_id);
    }

    #[Test]
    public function it_gets_user_progress_by_multiple_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2 = User::factory()->create(['tenant_id' => $tenant2->id]);

        UserProgress::factory()->create(['user_id' => $user1->id]);
        UserProgress::factory()->create(['user_id' => $user2->id]);
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['tenant_id' => [$tenant1->id, $tenant2->id]]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());

        $tenantIds = $result->pluck('user.tenant_id')->all();
        $this->assertContains($tenant1->id, $tenantIds);
        $this->assertContains($tenant2->id, $tenantIds);
    }

    #[Test]
    public function it_gets_user_progress_by_one_course_id()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        UserProgress::factory()->create(['lesson_id' => $lesson->id]);
        UserProgress::factory()->create();
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['course_id' => $course->id]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($lesson->id, $result->first()->lesson->id);
    }

    #[Test]
    public function it_gets_user_progress_by_multiple_course_id()
    {
        $course1 = Course::factory()->create();
        $node1 = Node::factory()->create(['course_id' => $course1->id]);
        $lesson1 = Lesson::factory()->create(['node_id' => $node1->id]);

        $course2 = Course::factory()->create();
        $node2 = Node::factory()->create(['course_id' => $course2->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node2->id]);

        UserProgress::factory()->create(['lesson_id' => $lesson1->id]);
        UserProgress::factory()->create(['lesson_id' => $lesson2->id]);
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['course_id' => [$course1->id, $course2->id]]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());

        $lessonIds = $result->pluck('lesson.id')->all();
        $this->assertContains($lesson1->id, $lessonIds);
        $this->assertContains($lesson2->id, $lessonIds);
    }

    #[Test]
    public function it_gets_user_progress_by_one_node_id()
    {
        $node = Node::factory()->create();
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        UserProgress::factory()->create(['lesson_id' => $lesson->id]);
        UserProgress::factory()->create();
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['node_id' => $node->id]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($lesson->id, $result->first()->lesson->id);
    }

    #[Test]
    public function it_gets_user_progress_by_multiple_node_id()
    {
        $node1 = Node::factory()->create();
        $lesson1 = Lesson::factory()->create(['node_id' => $node1->id]);

        $node2 = Node::factory()->create();
        $lesson2 = Lesson::factory()->create(['node_id' => $node2->id]);

        UserProgress::factory()->create(['lesson_id' => $lesson1->id]);
        UserProgress::factory()->create(['lesson_id' => $lesson2->id]);
        UserProgress::factory()->create();

        $dto = UserProgressRepositoryDTO::fromArray(['node_id' => [$node1->id, $node2->id]]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());

        $lessonIds = $result->pluck('lesson.id')->all();
        $this->assertContains($lesson1->id, $lessonIds);
        $this->assertContains($lesson2->id, $lessonIds);
    }

    #[Test]
    public function it_gets_user_progress_only_from_not_completed_courses()
    {
        $user = User::factory()->create();

        $notCompletedCourse = Course::factory()->create();
        $notCompletedNode = Node::factory()->create(['course_id' => $notCompletedCourse->id]);
        $notCompletedLesson = Lesson::factory()->create(['node_id' => $notCompletedNode->id]);
        $user->courses()->attach($notCompletedCourse->id, ['completed_at' => null]);
        $notCompletedProgress = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $notCompletedLesson->id,
        ]);

        $completedCourse = Course::factory()->create();
        $completedNode = Node::factory()->create(['course_id' => $completedCourse->id]);
        $completedLesson = Lesson::factory()->create(['node_id' => $completedNode->id]);
        $user->courses()->attach($completedCourse->id, ['completed_at' => now()]);
        UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $completedLesson->id,
        ]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'only_not_completed_courses' => true,
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($notCompletedProgress->id, $result->first()->id);
    }

    #[Test]
    public function it_correlates_not_completed_course_filter_with_the_owning_user()
    {
        $userWithCompletedEnrollment = User::factory()->create();
        $userWithOpenEnrollment = User::factory()->create();

        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $userWithCompletedEnrollment->courses()->attach($course->id, ['completed_at' => now()]);
        $userWithOpenEnrollment->courses()->attach($course->id, ['completed_at' => null]);

        UserProgress::factory()->create([
            'user_id' => $userWithCompletedEnrollment->id,
            'lesson_id' => $lesson->id,
        ]);
        $openProgress = UserProgress::factory()->create([
            'user_id' => $userWithOpenEnrollment->id,
            'lesson_id' => $lesson->id,
        ]);

        $dto = UserProgressRepositoryDTO::fromArray([
            'only_not_completed_courses' => true,
        ]);

        $result = $this->repository->getUserProgresses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertEquals($openProgress->id, $result->first()->id);
    }

    #[Test]
    public function it_deletes_user_progress(){
        $userProgress = UserProgress::factory()->create();
        $this->repository->delete($userProgress);
        $this->assertSoftDeleted('user_progress', ['id' => $userProgress->id]);
    }
}
