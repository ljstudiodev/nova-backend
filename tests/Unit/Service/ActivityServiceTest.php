<?php

namespace Service;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Enums\AchievementMetrics;
use App\Models\Payment;
use App\DTO\Repository\ActivityRepositoryDTO;
use App\DTO\Service\ActivityServiceDTO;
use App\Enums\ActivityTypes;
use App\Enums\DeviceTypes;
use App\Models\Activity;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Models\UserProgress;
use App\Events\UserAchievementMetricCheckEvent;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Services\Implementation\ActivityService;
use App\Validators\ActivityValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([UserAchievementMetricCheckEvent::class]);
    }

    #[Test]
    public function it_returns_correct_json_structure_for_activity_list_and_default_paginate_qtd()
    {
        $activity = Activity::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($activity->take(10), 10,10,1);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'perPage' => 10
        ]);

        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $k => $activityItem) {
            $this->assertEquals($activity[$k]->id, $activityItem['id']);
            $this->assertEquals($activity[$k]->exam_attempt, $activityItem['exam_attempt']);
            $this->assertEquals($activity[$k]->user_progress, $activityItem['user_progress']);
            $this->assertEquals($activity[$k]->ip_address, $activityItem['ip_address']);
            $this->assertEquals($activity[$k]->created_at, $activityItem['created_at']);
            $this->assertEquals($activity[$k]->updated_at, $activityItem['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        Activity::factory()->count(10)->create();
        $activity = Activity::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($activity->take(8), 10,8,1);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'perPage' => 8
        ]);
        $result = $service->list($dto);


        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_activity_type_list()
    {
        $activityType = ActivityTypes::CREATE->value;
        $activityFiltered = Activity::factory()->create(['activity_type' => $activityType]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => $activityType
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->activity_type->value, $json[0]['activity_type']);
    }

    #[Test]
    public function it_filters_by_multiple_activity_type_list()
    {

        $activityType1 = ActivityTypes::CREATE->value;
        $activityType2 = ActivityTypes::UPDATE->value;
        $activityFiltered1 = Activity::factory()->create(['activity_type' => $activityType1]);
        $activityFiltered2 = Activity::factory()->create(['activity_type' => $activityType2]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered1, $activityFiltered2]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => [$activityType1, $activityType2]
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(2, $json);
        $this->assertEquals($activityFiltered1->activity_type->value, $json[0]['activity_type']);
        $this->assertEquals($activityFiltered2->activity_type->value, $json[1]['activity_type']);
    }

    #[Test]
    public function it_fails_filters_by_activity_type_list()
    {

        $activityType = 'abc';

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('getActivities');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => $activityType
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The activity type must be a activity type or an array of activity types.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_by_one_exam_attempt_list()
    {

        $examAttempt = ExamAttempt::factory()->create();
        $activityFiltered = Activity::factory()->create(['exam_attempt_id' => $examAttempt->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'exam_attempt_id' => $examAttempt->id
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->exam_attempt_id, $json[0]['exam_attempt_id']);
    }

    #[Test]
    public function it_filters_by_multiple_exam_attempt_list()
    {

        $examAttempt1 = ExamAttempt::factory()->create();
        $examAttempt2 = ExamAttempt::factory()->create();
        $activityFiltered1 = Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        $activityFiltered2 = Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered1, $activityFiltered2]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'exam_attempt_id' => [$examAttempt1->id, $examAttempt2->id]
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(2, $json);
        $this->assertEquals($activityFiltered1->exam_attempt->id, $json[0]['exam_attempt_id']);
        $this->assertEquals($activityFiltered2->exam_attempt->id, $json[1]['exam_attempt_id']);
    }

    #[Test]
    public function it_fails_filters_by_exam_attempt_list()
    {

        $examAttempt = ExamAttempt::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('getActivities');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'exam_attempt_id' => [$examAttempt->name]
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage( 'The exam attempt id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_by_one_user_progress_list()
    {

        $userProgress = UserProgress::factory()->create();
        $activityFiltered = Activity::factory()->create(['user_progress_id' => $userProgress->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_progress_id' => $userProgress->id
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->user_progress->id, $json[0]['user_progress_id']);
    }

    #[Test]
    public function it_filters_by_multiple_user_progress_list()
    {

        $userProgress1 = UserProgress::factory()->create();
        $userProgress2 = UserProgress::factory()->create();
        $activityFiltered1 = Activity::factory()->create(['user_progress_id' => $userProgress1->id]);
        $activityFiltered2 = Activity::factory()->create(['user_progress_id' => $userProgress2->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered1, $activityFiltered2]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_progress_id' => [$userProgress1->id, $userProgress2->id]
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(2, $json);
        $this->assertEquals($activityFiltered1->user_progress->id, $json[0]['user_progress_id']);
        $this->assertEquals($activityFiltered2->user_progress->id, $json[1]['user_progress_id']);
    }

    #[Test]
    public function it_fails_filters_by_user_progress_list()
    {

        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('getActivities');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_progress_id' => [$userProgress->name]
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage( 'The user progress id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_by_ip_address_list()
    {

        $activityFiltered = Activity::factory()->create(['ip_address' => '127.0.0.1']);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'ip_address' => '127.0.0.1'
        ]);
        $result = $service->list($dto);

        $json = $result->toArray();
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->ip_address, $json[0]['ip_address']);
    }

    #[Test]
    public function it_creates_activity(){
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();
        $activity = Activity::factory()->create([
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'activity_type' => ActivityTypes::CREATE->value
        ]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->andReturn($activity);

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'ip_address' => '127.0.0.1',
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_creates_activity_with_device_type_resolved_from_flags()
    {
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->withArgs(function (ActivityRepositoryDTO $dto) {
                return $dto->device_type === DeviceTypes::MOBILE->value;
            })
            ->andReturn(Activity::factory()->create());

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'is_mobile' => true,
            'is_desktop' => false,
            'is_tablet' => false,
            'is_robot' => false,
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_creates_activity_with_device_type_desktop()
    {
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->withArgs(function (ActivityRepositoryDTO $dto) {
                return $dto->device_type === DeviceTypes::DESKTOP->value;
            })
            ->andReturn(Activity::factory()->create());

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'is_mobile' => false,
            'is_desktop' => true,
            'is_tablet' => false,
            'is_robot' => false,
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_creates_activity_with_device_type_tablet()
    {
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->withArgs(function (ActivityRepositoryDTO $dto) {
                return $dto->device_type === DeviceTypes::TABLET->value;
            })
            ->andReturn(Activity::factory()->create());

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'is_mobile' => false,
            'is_desktop' => false,
            'is_tablet' => true,
            'is_robot' => false,
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_creates_activity_with_device_type_robot()
    {
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->withArgs(function (ActivityRepositoryDTO $dto) {
                return $dto->device_type === DeviceTypes::ROBOT->value;
            })
            ->andReturn(Activity::factory()->create());

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'is_mobile' => false,
            'is_desktop' => false,
            'is_tablet' => false,
            'is_robot' => true,
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_creates_activity_with_device_type_system_when_no_flags_set()
    {
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->withArgs(function (ActivityRepositoryDTO $dto) {
                return $dto->device_type === DeviceTypes::SYSTEM->value;
            })
            ->andReturn(Activity::factory()->create());

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_fails_creates_activity_without_exam_attempt_nor_user_progress(){
        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('create');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_fails_creates_activity_with_user_id(){
        $user = User::factory()->create();
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('create');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_id' => $user->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id field is prohibited.');
        $service->create($dto);
    }

    #[Test]
    public function it_fails_creates_activity_exam_attempt_not_exists(){
        $user = User::factory()->create();
        $examAttempt = ExamAttempt::factory()->create();
        Activity::factory()->create([
            'exam_attempt_id' => $examAttempt->id,
            'activity_type' => ActivityTypes::CREATE->value,
        ]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('create');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_id' => $user->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => 99,
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected exam attempt id is invalid.');
        $service->create($dto);
    }

    #[Test]
    public function it_fails_creates_activity_user_progress_not_exists(){
        $user = User::factory()->create();
        $userProgress = UserProgress::factory()->create();
        Activity::factory()->create([
            'user_progress_id' => $userProgress->id,
            'activity_type' => ActivityTypes::CREATE->value
        ]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('create');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_id' => $user->id,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => 99,
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected user progress id is invalid.');
        $service->create($dto);
    }

    #[Test]
    public function it_fails_creates_activity_type_not_exists(){
        $user = User::factory()->create();
        $userProgress = UserProgress::factory()->create();
        $examAttempt = ExamAttempt::factory()->create();
        Activity::factory()->create([
            'user_progress_id' => $userProgress->id,
            'exam_attempt_id' => $examAttempt->id,
            'activity_type' => ActivityTypes::CREATE->value
        ]);

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('create');

        $this->app->instance(ActivityRepositoryInterface::class, $activityRepository);

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $dto = ActivityServiceDTO::fromArray([
            'user_id' => $user->id,
            'exam_attempt_id' => $examAttempt->id,
            'activity_type' => 'abc',
            'user_progress_id' => $userProgress->id,
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected activity type is invalid.');
        $service->create($dto);
    }

    #[Test]
    public function it_filters_by_one_payment_list()
    {
        $payment = Payment::factory()->create();
        $activityFiltered = Activity::factory()->create(['payment_id' => $payment->id]);
        Activity::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->withArgs(fn (ActivityRepositoryDTO $dto) => $dto->payment_id === $payment->id)
            ->andReturn(new Collection([$activityFiltered]));

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $result = $service->list(ActivityServiceDTO::fromArray(['payment_id' => $payment->id]));

        $this->assertCount(1, $result->toArray());
        $this->assertEquals($payment->id, $result->toArray()[0]['payment_id']);
    }

    #[Test]
    public function it_filters_by_multiple_payment_list()
    {
        $payments = Payment::factory()->count(2)->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('getActivities')
            ->once()
            ->withArgs(fn (ActivityRepositoryDTO $dto) => $dto->payment_id === $payments->pluck('id')->all())
            ->andReturn(new Collection());

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $service->list(ActivityServiceDTO::fromArray(['payment_id' => $payments->pluck('id')->all()]));

        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_filters_by_payment_list()
    {
        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldNotReceive('getActivities');

        $service = new ActivityService($activityRepository, new ActivityValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The payment id must be an integer or an array of integers.');
        $service->list(ActivityServiceDTO::fromArray(['payment_id' => [1, 'abc']]));
    }

    #[Test]
    public function it_creates_activity_with_only_payment_id()
    {
        $payment = Payment::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->withArgs(fn (ActivityRepositoryDTO $dto) =>
                $dto->payment_id === $payment->id
                && $dto->exam_attempt_id === null
                && $dto->user_progress_id === null
            )
            ->andReturn(Activity::factory()->create(['payment_id' => $payment->id]));

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $service->create(ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'payment_id' => $payment->id,
            'ip_address' => '127.0.0.1',
        ]));

        Event::assertNotDispatched(UserAchievementMetricCheckEvent::class);
    }

    #[Test]
    public function it_creates_activity_with_only_exam_attempt_id()
    {
        $examAttempt = ExamAttempt::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->andReturn(Activity::factory()->create(['exam_attempt_id' => $examAttempt->id]));

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $service->create(ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::UPDATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'ip_address' => '127.0.0.1',
        ]));

        Event::assertNotDispatched(UserAchievementMetricCheckEvent::class);
    }

    #[Test]
    public function it_creates_activity_with_only_user_progress_id()
    {
        $userProgress = UserProgress::factory()->create();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')
            ->once()
            ->andReturn(Activity::factory()->create(['user_progress_id' => $userProgress->id]));

        $service = new ActivityService($activityRepository, new ActivityValidator());
        $service->create(ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => $userProgress->id,
            'ip_address' => '127.0.0.1',
        ]));

        Event::assertDispatched(UserAchievementMetricCheckEvent::class);
    }

    public static function activityTypesThatCountAsVideoActivity(): array
    {
        return [
            'create' => [ActivityTypes::CREATE],
            'update' => [ActivityTypes::UPDATE],
        ];
    }

    #[Test]
    #[DataProvider('activityTypesThatCountAsVideoActivity')]
    public function it_dispatches_video_active_days_metric_when_user_progress_activity_is_not_a_delete(ActivityTypes $type)
    {
        $userProgress = UserProgress::factory()->create();
        $activity = Activity::factory()->create([
            'user_progress_id' => $userProgress->id,
            'activity_type' => $type->value,
        ]);

        $service = $this->makeServiceWithStubbedValidatorReturning($activity);
        $service->create(ActivityServiceDTO::fromArray([
            'activity_type' => $type->value,
            'user_progress_id' => $userProgress->id,
        ]));

        Event::assertDispatchedTimes(UserAchievementMetricCheckEvent::class, 1);
        Event::assertDispatched(UserAchievementMetricCheckEvent::class, fn (UserAchievementMetricCheckEvent $event) =>
            $event->user_id === $userProgress->user_id
            && $event->metric === AchievementMetrics::VIDEO_ACTIVE_DAYS
        );
    }

    #[Test]
    public function it_does_not_dispatch_video_active_days_metric_when_activity_type_is_delete()
    {
        $userProgress = UserProgress::factory()->create();
        $activity = Activity::factory()->create([
            'user_progress_id' => $userProgress->id,
            'activity_type' => ActivityTypes::DELETE->value,
        ]);

        $service = $this->makeServiceWithStubbedValidatorReturning($activity);
        $service->create(ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::DELETE->value,
            'user_progress_id' => $userProgress->id,
        ]));

        Event::assertNotDispatched(UserAchievementMetricCheckEvent::class);
    }

    #[Test]
    public function it_does_not_dispatch_video_active_days_metric_without_user_progress_id()
    {
        $examAttempt = ExamAttempt::factory()->create();
        $activity = Activity::factory()->create([
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => null,
            'activity_type' => ActivityTypes::CREATE->value,
        ]);

        $service = $this->makeServiceWithStubbedValidatorReturning($activity);
        $service->create(ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
        ]));

        Event::assertNotDispatched(UserAchievementMetricCheckEvent::class);
    }

    private function makeServiceWithStubbedValidatorReturning(Activity $activity): ActivityService
    {
        $validator = Mockery::mock(ActivityValidator::class);
        $validator->shouldReceive('validate')->once();

        $activityRepository = Mockery::mock(ActivityRepositoryInterface::class);
        $activityRepository->shouldReceive('create')->once()->andReturn($activity);

        return new ActivityService($activityRepository, $validator);
    }
}
