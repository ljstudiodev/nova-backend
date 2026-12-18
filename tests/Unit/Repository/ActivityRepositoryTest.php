<?php

namespace Repository;

use App\Models\Payment;
use App\DTO\Repository\ActivityRepositoryDTO;
use App\Enums\ActivityTypes;
use App\Enums\DeviceTypes;
use App\Enums\OrderDirection;
use App\Models\Activity;
use App\Models\Course;
use App\Models\Customer;
use App\Models\ExamAttempt;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserProgress;
use App\Repositories\Implementation\ActivityRepository;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityRepositoryTest extends TestCase
{
    private ActivityRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(ActivityRepository::class);
    }

    #[Test]
    public function it_creates_activity()
    {
        $user = User::factory()->create();
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $dto = ActivityRepositoryDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'ip_address' => '127.0.0.1',
            'user_id' => $user->id,
            'browser' => 'Chrome',
            'os' => 'Windows',
            'device_type' => DeviceTypes::DESKTOP->value,
            'device' => 'Desktop PC',
            'robot' => null,
        ]);

        $activity = $this->repository->create($dto);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals($dto->activity_type, $activity->activity_type->value);
        $this->assertEquals($dto->exam_attempt_id, $activity->exam_attempt->id);
        $this->assertEquals($dto->user_progress_id, $activity->user_progress->id);
        $this->assertEquals($dto->ip_address, $activity->ip_address);
        $this->assertEquals($dto->browser, $activity->browser);
        $this->assertEquals($dto->os, $activity->os);
        $this->assertEquals($dto->device_type, $activity->device_type->value);
        $this->assertEquals($dto->device, $activity->device);
        $this->assertDatabaseHas('activities', [
            'activity_type' => ActivityTypes::CREATE->value,
            'browser' => 'Chrome',
            'os' => 'Windows',
            'device_type' => DeviceTypes::DESKTOP->value,
        ]);
    }

    #[Test]
    public function it_gets_activities_by_one_activity_type()
    {
        Activity::factory()->create(['activity_type' => ActivityTypes::CREATE->value]);
        Activity::factory()->create(['activity_type' => ActivityTypes::DELETE->value]);
        Activity::factory()->create(['activity_type' => ActivityTypes::UPDATE->value]);

        $dto = ActivityRepositoryDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertCount(1, $activities->items());
        $this->assertEquals(ActivityTypes::CREATE->value, $activities->first()->activity_type->value);
    }

    #[Test]
    public function it_gets_activities_by_multiple_activity_type()
    {
        Activity::factory()->create(['activity_type' => ActivityTypes::CREATE->value]);
        Activity::factory()->create(['activity_type' => ActivityTypes::DELETE->value]);
        Activity::factory()->create(['activity_type' => ActivityTypes::UPDATE->value]);

        $dto = ActivityRepositoryDTO::fromArray([
            'activity_type' => [ActivityTypes::CREATE->value, ActivityTypes::DELETE->value],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
        $this->assertCount(2, $activities->items());
        $this->assertEquals(ActivityTypes::CREATE->value, $activities->first()->activity_type->value);
        $this->assertEquals(ActivityTypes::DELETE->value, $activities->last()->activity_type->value);
    }

    #[Test]
    public function it_gets_activities_by_one_exam_attempt()
    {
        $examAttempt = ExamAttempt::factory()->create();
        Activity::factory()->create(['exam_attempt_id' => $examAttempt->id]);
        Activity::factory()->create();
        Activity::factory()->create();

        $dto = ActivityRepositoryDTO::fromArray([
            'exam_attempt_id' => $examAttempt->id,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertCount(1, $activities->items());
        $this->assertEquals($examAttempt->id, $activities->first()->exam_attempt->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_exam_attempt()
    {
        $examAttempt1 = ExamAttempt::factory()->create();
        $examAttempt2 = ExamAttempt::factory()->create();
        $examAttempt3 = ExamAttempt::factory()->create();

        Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt3->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'exam_attempt_id' => [$examAttempt1->id, $examAttempt2->id],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
        $this->assertCount(2, $activities->items());
        $this->assertEquals($examAttempt1->id, $activities->first()->exam_attempt->id);
        $this->assertEquals($examAttempt2->id, $activities->last()->exam_attempt->id);
    }

    #[Test]
    public function it_gets_activities_by_one_user_progress()
    {
        $userProgress = UserProgress::factory()->create();
        Activity::factory()->create(['user_progress_id' => $userProgress->id]);
        Activity::factory()->create();
        Activity::factory()->create();

        $dto = ActivityRepositoryDTO::fromArray([
            'user_progress_id' => $userProgress->id,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertCount(1, $activities->items());
        $this->assertEquals($userProgress->id, $activities->first()->user_progress->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_user_progress()
    {
        $userProgress1 = UserProgress::factory()->create();
        $userProgress2 = UserProgress::factory()->create();
        $userProgress3 = UserProgress::factory()->create();

        Activity::factory()->create(['user_progress_id' => $userProgress1->id]);
        Activity::factory()->create(['user_progress_id' => $userProgress2->id]);
        Activity::factory()->create(['user_progress_id' => $userProgress3->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'user_progress_id' => [$userProgress1->id, $userProgress2->id],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
        $this->assertCount(2, $activities->items());
        $this->assertEquals($userProgress1->id, $activities->first()->user_progress->id);
        $this->assertEquals($userProgress2->id, $activities->last()->user_progress->id);
    }

    #[Test]
    public function it_gets_activities_by_ip_address()
    {
        $activity = Activity::factory()->create(['ip_address' => '127.0.0.1']);
        Activity::factory()->create();
        Activity::factory()->create();

        $dto = ActivityRepositoryDTO::fromArray([
            'ip_address' => '127.0.0.1',
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertCount(1, $activities->items());
        $this->assertEquals($activity->ip_address, $activities->first()->ip_address);
    }

    #[Test]
    public function it_gets_activities_by_browser()
    {
        $activity = Activity::factory()->create(['browser' => 'Chrome']);
        Activity::factory()->create(['browser' => 'Firefox']);
        Activity::factory()->create(['browser' => 'Safari']);

        $dto = ActivityRepositoryDTO::fromArray([
            'browser' => 'Chrome',
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->browser, $activities->first()->browser);
    }

    #[Test]
    public function it_gets_activities_by_os()
    {
        $activity = Activity::factory()->create(['os' => 'Windows']);
        Activity::factory()->create(['os' => 'Linux']);
        Activity::factory()->create(['os' => 'macOS']);

        $dto = ActivityRepositoryDTO::fromArray([
            'os' => 'Windows',
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->os, $activities->first()->os);
    }

    #[Test]
    public function it_gets_activities_by_device_type()
    {
        $activity = Activity::factory()->create(['device_type' => DeviceTypes::MOBILE->value]);
        Activity::factory()->create(['device_type' => DeviceTypes::DESKTOP->value]);
        Activity::factory()->create(['device_type' => DeviceTypes::TABLET->value]);

        $dto = ActivityRepositoryDTO::fromArray([
            'device_type' => DeviceTypes::MOBILE->value,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals(DeviceTypes::MOBILE->value, $activities->first()->device_type->value);
    }

    #[Test]
    public function it_gets_activities_by_device()
    {
        $activity = Activity::factory()->create(['device' => 'iPhone']);
        Activity::factory()->create(['device' => 'Samsung Galaxy']);
        Activity::factory()->create(['device' => 'iPad']);

        $dto = ActivityRepositoryDTO::fromArray([
            'device' => 'iPhone',
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->device, $activities->first()->device);
    }

    #[Test]
    public function it_gets_activities_by_robot()
    {
        $activity = Activity::factory()->create(['robot' => 'Googlebot']);
        Activity::factory()->create(['robot' => null]);
        Activity::factory()->create(['robot' => null]);

        $dto = ActivityRepositoryDTO::fromArray([
            'robot' => 'Googlebot',
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->robot, $activities->first()->robot);
    }

    #[Test]
    public function it_gets_activities_by_created_at()
    {
        Activity::factory()->create(['created_at' => '2026-01-01']);
        $activity1 = Activity::factory()->create(['created_at' => '2026-01-03']);
        $activity2 = Activity::factory()->create(['created_at' => '2026-01-05']);

        $dto = ActivityRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
        $this->assertCount(2, $activities->items());
        $this->assertEquals($activity1->name, $activities->first()->name);
        $this->assertEquals($activity2->name, $activities->last()->name);
    }

    #[Test]
    public function it_gets_activities_by_updated_at()
    {
        Activity::factory()->create(['updated_at' => '2026-01-01']);
        $activity1 = Activity::factory()->create(['updated_at' => '2026-01-03']);
        $activity2 = Activity::factory()->create(['updated_at' => '2026-01-05']);

        $dto = ActivityRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
        $this->assertCount(2, $activities->items());
        $this->assertEquals($activity1->name, $activities->first()->name);
        $this->assertEquals($activity2->name, $activities->last()->name);
    }

    #[Test]
    public function it_gets_activities_by_one_customer_id()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $user1 = User::factory()->create(['customer_id' => $customer1->id]);
        $user2 = User::factory()->create(['customer_id' => $customer2->id]);

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $user1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $user2->id]);
        $activity = Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'customer_id' => $customer1->id,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_customer_id()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $customer3 = Customer::factory()->create();
        $user1 = User::factory()->create(['customer_id' => $customer1->id]);
        $user2 = User::factory()->create(['customer_id' => $customer2->id]);
        $user3 = User::factory()->create(['customer_id' => $customer3->id]);

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $user1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $user2->id]);
        $examAttempt3 = ExamAttempt::factory()->create(['user_id' => $user3->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt3->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'customer_id' => [$customer1->id, $customer2->id],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
    }

    #[Test]
    public function it_gets_activities_by_one_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2 = User::factory()->create(['tenant_id' => $tenant2->id]);

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $user1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $user2->id]);
        $activity = Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'tenant_id' => $tenant1->id,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $tenant3 = Tenant::factory()->create();
        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2 = User::factory()->create(['tenant_id' => $tenant2->id]);
        $user3 = User::factory()->create(['tenant_id' => $tenant3->id]);

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $user1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $user2->id]);
        $examAttempt3 = ExamAttempt::factory()->create(['user_id' => $user3->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt3->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'tenant_id' => [$tenant1->id, $tenant2->id],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
    }

    #[Test]
    public function it_gets_activities_by_one_instructor_id()
    {
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        $course1 = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $course2 = Course::factory()->create(['instructor_id' => $instructor2->id]);

        $student1 = User::factory()->create();
        $student2 = User::factory()->create();
        $this->enrollUserInCourse($student1->id, $course1->id);
        $this->enrollUserInCourse($student2->id, $course2->id);

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $student1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $student2->id]);
        $activity = Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'instructor_id' => $instructor1->id,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_instructor_id()
    {
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        $instructor3 = User::factory()->create();
        $course1 = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $course2 = Course::factory()->create(['instructor_id' => $instructor2->id]);
        $course3 = Course::factory()->create(['instructor_id' => $instructor3->id]);

        $student1 = User::factory()->create();
        $student2 = User::factory()->create();
        $student3 = User::factory()->create();
        $this->enrollUserInCourse($student1->id, $course1->id);
        $this->enrollUserInCourse($student2->id, $course2->id);
        $this->enrollUserInCourse($student3->id, $course3->id);

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $student1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $student2->id]);
        $examAttempt3 = ExamAttempt::factory()->create(['user_id' => $student3->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt3->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'instructor_id' => [$instructor1->id, $instructor2->id],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
    }

    #[Test]
    public function it_gets_activities_by_one_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $user1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $user2->id]);
        $activity = Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'user_id' => $user1->id,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $examAttempt1 = ExamAttempt::factory()->create(['user_id' => $user1->id]);
        $examAttempt2 = ExamAttempt::factory()->create(['user_id' => $user2->id]);
        $examAttempt3 = ExamAttempt::factory()->create(['user_id' => $user3->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create(['exam_attempt_id' => $examAttempt3->id]);

        $dto = ActivityRepositoryDTO::fromArray([
            'user_id' => [$user1->id, $user2->id],
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(2, $activities->count());
    }

    private function enrollUserInCourse(int $userId, int $courseId): void
    {
        DB::table('user_has_courses')->insert([
            'user_id' => $userId,
            'course_id' => $courseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    #[Test]
    public function it_gets_all_activities_when_no_filter_with_paginate_set()
    {
        Activity::factory()->count(10)->create();

        $dto = ActivityRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(10, $activities->total());
        $this->assertCount(5, $activities->items());
    }

    #[Test]
    public function it_gets_all_activities_when_no_filter_with_no_paginate_set()
    {
        Activity::factory()->count(15)->create();

        $dto = ActivityRepositoryDTO::fromArray([]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(15, $activities->total());
        $this->assertCount(10, $activities->items());
    }

    #[Test]
    public function it_gets_all_activities_when_perpage_is_all()
    {
        Activity::factory()->count(12)->create();

        $dto = ActivityRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getActivities($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_activities_when_no_filter_with_order_column_and_order_direction_set()
    {
        $activity1 = Activity::factory()->create(['activity_type' => ActivityTypes::DELETE->value]);
        $activity2 = Activity::factory()->create(['activity_type' => ActivityTypes::CREATE->value]);
        $activity3 = Activity::factory()->create(['activity_type' => ActivityTypes::UPDATE->value]);

        $dto = ActivityRepositoryDTO::fromArray([
            'orderColumn' => 'activity_type',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $activities = $this->repository->getActivities($dto);

        $this->assertEquals(3, $activities->count());
        $this->assertCount(3, $activities->items());
        $this->assertEquals($activity3->activity_type, $activities[0]->activity_type);
        $this->assertEquals($activity1->activity_type, $activities[1]->activity_type);
        $this->assertEquals($activity2->activity_type, $activities[2]->activity_type);
    }

    #[Test]
    public function it_gets_distinct_days_the_user_watched_a_lesson()
    {
        $user = User::factory()->create();
        $progress = UserProgress::factory()->create(['user_id' => $user->id]);

        Activity::factory()->create([
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => $progress->id,
            'created_at' => '2026-09-10 10:00:00',
        ]);
        // mesma lesson, dia diferente -- ainda conta como outro dia ativo
        Activity::factory()->create([
            'activity_type' => ActivityTypes::UPDATE->value,
            'user_progress_id' => $progress->id,
            'created_at' => '2026-09-12 09:00:00',
        ]);
        // mesmo dia da primeira -- nao deve contar como um novo dia
        Activity::factory()->create([
            'activity_type' => ActivityTypes::DELETE->value,
            'user_progress_id' => $progress->id,
            'created_at' => '2026-09-10 18:00:00',
        ]);

        $days = $this->repository->getUserProgressDaily($user->id);

        $this->assertCount(2, $days);
        $this->assertEqualsCanonicalizing(['2026-09-10', '2026-09-12'], $days->values()->all());
    }

    #[Test]
    public function it_ignores_activities_not_linked_to_user_progress_for_progress_daily()
    {
        $user = User::factory()->create();
        $examAttempt = ExamAttempt::factory()->create(['user_id' => $user->id]);

        Activity::factory()->create([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'created_at' => '2026-09-10 10:00:00',
        ]);

        $days = $this->repository->getUserProgressDaily($user->id);

        $this->assertCount(0, $days);
    }

    #[Test]
    public function it_ignores_user_progress_activities_from_other_users_for_progress_daily()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherProgress = UserProgress::factory()->create(['user_id' => $otherUser->id]);

        Activity::factory()->create([
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => $otherProgress->id,
            'created_at' => '2026-09-10 10:00:00',
        ]);

        $days = $this->repository->getUserProgressDaily($user->id);

        $this->assertCount(0, $days);
    }

    #[Test]
    public function it_creates_activity_with_only_payment_id()
    {
        $payment = Payment::factory()->create();

        $activity = $this->repository->create(ActivityRepositoryDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'payment_id' => $payment->id,
            'ip_address' => '127.0.0.1',
            'device_type' => DeviceTypes::DESKTOP->value,
        ]));

        $this->assertEquals($payment->id, $activity->payment->id);
        $this->assertNull($activity->exam_attempt_id);
        $this->assertNull($activity->user_progress_id);
        $this->assertDatabaseHas('activities', ['id' => $activity->id, 'payment_id' => $payment->id]);
    }

    #[Test]
    public function it_gets_activities_by_one_payment_id()
    {
        $payment1 = Payment::factory()->create();
        $payment2 = Payment::factory()->create();
        $activity = Activity::factory()->create(['payment_id' => $payment1->id]);
        Activity::factory()->create(['payment_id' => $payment2->id]);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'payment_id' => $payment1->id,
        ]));

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_multiple_payment_id()
    {
        $payment1 = Payment::factory()->create();
        $payment2 = Payment::factory()->create();
        $payment3 = Payment::factory()->create();
        Activity::factory()->create(['payment_id' => $payment1->id]);
        Activity::factory()->create(['payment_id' => $payment2->id]);
        Activity::factory()->create(['payment_id' => $payment3->id]);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'payment_id' => [$payment1->id, $payment2->id],
        ]));

        $this->assertEquals(2, $activities->count());
    }

    #[Test]
    public function it_gets_activities_by_customer_id_through_payment_user()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $user1 = User::factory()->create(['customer_id' => $customer1->id]);
        $user2 = User::factory()->create(['customer_id' => $customer2->id]);

        $activity = $this->createPaymentActivity($user1);
        $this->createPaymentActivity($user2);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'customer_id' => $customer1->id,
        ]));

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_tenant_id_through_payment_user()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2 = User::factory()->create(['tenant_id' => $tenant2->id]);

        $activity = $this->createPaymentActivity($user1);
        $this->createPaymentActivity($user2);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'tenant_id' => $tenant1->id,
        ]));

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_user_id_through_payment()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $activity = $this->createPaymentActivity($user1);
        $this->createPaymentActivity($user2);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'user_id' => $user1->id,
        ]));

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_instructor_id_through_payment_user_courses()
    {
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        $course1 = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $course2 = Course::factory()->create(['instructor_id' => $instructor2->id]);

        $student1 = User::factory()->create();
        $student2 = User::factory()->create();
        $this->enrollUserInCourse($student1->id, $course1->id);
        $this->enrollUserInCourse($student2->id, $course2->id);

        $activity = $this->createPaymentActivity($student1);
        $this->createPaymentActivity($student2);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'instructor_id' => $instructor1->id,
        ]));

        $this->assertEquals(1, $activities->count());
        $this->assertEquals($activity->id, $activities->first()->id);
    }

    #[Test]
    public function it_gets_activities_by_activity_type_create_update_and_delete()
    {
        Activity::factory()->create(['activity_type' => ActivityTypes::CREATE->value]);
        Activity::factory()->create(['activity_type' => ActivityTypes::UPDATE->value]);
        Activity::factory()->create(['activity_type' => ActivityTypes::DELETE->value]);

        foreach (ActivityTypes::cases() as $type) {
            $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
                'activity_type' => $type->value,
            ]));

            $this->assertEquals(1, $activities->count(), $type->value);
            $this->assertEquals($type, $activities->first()->activity_type);
        }
    }

    #[Test]
    public function it_orders_activities_by_payment_id()
    {
        $payment1 = Payment::factory()->create();
        $payment2 = Payment::factory()->create();
        Activity::factory()->create(['payment_id' => $payment1->id]);
        Activity::factory()->create(['payment_id' => $payment2->id]);

        $activities = $this->repository->getActivities(ActivityRepositoryDTO::fromArray([
            'orderColumn' => 'payment_id',
            'orderDirection' => OrderDirection::DESC,
        ]));

        $this->assertEquals($payment2->id, $activities->first()->payment_id);
        $this->assertEquals($payment1->id, $activities->last()->payment_id);
    }

    private function createPaymentActivity(User $user): Activity
    {
        $payment = Payment::factory()->create(['user_id' => $user->id]);

        return Activity::factory()->create([
            'exam_attempt_id' => null,
            'user_progress_id' => null,
            'payment_id' => $payment->id,
        ]);
    }

    #[Test]
    public function it_ignores_activities_of_soft_deleted_user_progress_for_progress_daily()
    {
        $user = User::factory()->create();
        $progress = UserProgress::factory()->create(['user_id' => $user->id]);

        Activity::factory()->create([
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => $progress->id,
            'created_at' => '2026-09-10 10:00:00',
        ]);

        $progress->delete();

        $days = $this->repository->getUserProgressDaily($user->id);

        $this->assertCount(0, $days);
    }

    #[Test]
    public function it_counts_both_create_and_update_activities_for_progress_daily()
    {
        $user = User::factory()->create();
        $progress = UserProgress::factory()->create(['user_id' => $user->id]);

        Activity::factory()->create([
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => $progress->id,
            'created_at' => '2026-09-10 10:00:00',
        ]);
        Activity::factory()->create([
            'activity_type' => ActivityTypes::UPDATE->value,
            'user_progress_id' => $progress->id,
            'created_at' => '2026-09-11 10:00:00',
        ]);

        $days = $this->repository->getUserProgressDaily($user->id);

        $this->assertEqualsCanonicalizing(['2026-09-10', '2026-09-11'], $days->values()->all());
    }
}
