<?php

namespace Controller;

use App\Models\Payment;
use App\Enums\ActivityTypes;
use App\Enums\RoleNames;
use App\Models\Activity;
use App\Models\ExamAttempt;
use App\Models\UserProgress;
use App\Services\Contracts\ActivityServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ActivityControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_activity_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $activity = Activity::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($activity->take(10), 10,10,1);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/activities/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'activity_type',
                    'exam_attempt',
                    'user_progress',
                    'ip_address',
                    'created_at',
                    'updated_at'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $activity) {
            $this->assertIsInt($activity['id']);
            $this->assertIsArray($activity['exam_attempt']);
            $this->assertIsArray($activity['user_progress']);
            $this->assertIsString($activity['ip_address']);
            $this->assertIsString($activity['created_at']);
            $this->assertIsString($activity['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        Activity::factory()->count(10)->create();
        $activity = Activity::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($activity->take(8), 10,8,1);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/activities/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    #[DataProvider('allowedListRoles')]
    public function it_allows_get_list_by_trainer_director_manager_or_student(string $role)
    {
        $user = $this->authenticatedUser($role);
        Activity::factory()->count(10)->create();

        $paginated = new LengthAwarePaginator(new Collection(), 0, 10, 1);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/activities/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
    }

    public static function allowedListRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager' => [RoleNames::MANAGER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    public function it_filters_by_one_activity_type_list()
    {
        $user = $this->authenticatedUser();
        $activityType = ActivityTypes::CREATE->value;
        $activityFiltered = Activity::factory()->create(['activity_type' => $activityType]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?activity_type=$activityType", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->activity_type->value, $json[0]['activity_type']);
    }

    #[Test]
    public function it_filters_by_multiple_activity_type_list()
    {
        $user = $this->authenticatedUser();
        $activityType1 = ActivityTypes::CREATE->value;
        $activityType2 = ActivityTypes::UPDATE->value;
        $activityFiltered1 = Activity::factory()->create(['activity_type' => $activityType1]);
        $activityFiltered2 = Activity::factory()->create(['activity_type' => $activityType2]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered1, $activityFiltered2]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?activity_type[]=$activityType1&activity_type[]=$activityType2", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($activityFiltered1->activity_type->value, $json[0]['activity_type']);
        $this->assertEquals($activityFiltered2->activity_type->value, $json[1]['activity_type']);
    }

    #[Test]
    public function it_fails_filters_by_activity_type_list()
    {
        $user = $this->authenticatedUser();
        $activityType = 'abc';

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldNotReceive('list');

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson("/api/activities/list?activity_type=$activityType", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The activity type must be a activity type or an array of activity types.');
    }

    #[Test]
    public function it_filters_by_one_exam_attempt_list()
    {
        $user = $this->authenticatedUser();
        $examAttempt = ExamAttempt::factory()->create();
        $activityFiltered = Activity::factory()->create(['exam_attempt_id' => $examAttempt->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?exam_attempt_id=$examAttempt->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->exam_attempt->id, $json[0]['exam_attempt']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_exam_attempt_list()
    {
        $user = $this->authenticatedUser();
        $examAttempt1 = ExamAttempt::factory()->create();
        $examAttempt2 = ExamAttempt::factory()->create();
        $activityFiltered1 = Activity::factory()->create(['exam_attempt_id' => $examAttempt1->id]);
        $activityFiltered2 = Activity::factory()->create(['exam_attempt_id' => $examAttempt2->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered1, $activityFiltered2]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?exam_attempt_id[]=$examAttempt1->id&exam_attempt_id[]=$examAttempt2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($activityFiltered1->exam_attempt->id, $json[0]['exam_attempt']['id']);
        $this->assertEquals($activityFiltered2->exam_attempt->id, $json[1]['exam_attempt']['id']);
    }

    #[Test]
    public function it_fails_filters_by_exam_attempt_list()
    {
        $user = $this->authenticatedUser();
        $examAttempt = ExamAttempt::factory()->create();

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldNotReceive('list');

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson("/api/activities/list?exam_attempt_id[]=$examAttempt->name", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The exam attempt id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_by_one_user_progress_list()
    {
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();
        $activityFiltered = Activity::factory()->create(['user_progress_id' => $userProgress->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?user_progress_id=$userProgress->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->user_progress->id, $json[0]['user_progress']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_user_progress_list()
    {
        $user = $this->authenticatedUser();
        $userProgress1 = UserProgress::factory()->create();
        $userProgress2 = UserProgress::factory()->create();
        $activityFiltered1 = Activity::factory()->create(['user_progress_id' => $userProgress1->id]);
        $activityFiltered2 = Activity::factory()->create(['user_progress_id' => $userProgress2->id]);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered1, $activityFiltered2]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?user_progress_id[]=$userProgress1->id&user_progress_id[]=$userProgress2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($activityFiltered1->user_progress->id, $json[0]['user_progress']['id']);
        $this->assertEquals($activityFiltered2->user_progress->id, $json[1]['user_progress']['id']);
    }

    #[Test]
    public function it_fails_filters_by_user_progress_list()
    {
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldNotReceive('list');

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson("/api/activities/list?user_progress_id[]=$userProgress->name", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The user progress id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_by_ip_address_list()
    {
        $user = $this->authenticatedUser();
        $activityFiltered = Activity::factory()->create(['ip_address' => '127.0.0.1']);
        Activity::factory()->create();

        $collection = new Collection([$activityFiltered]);

        $entityService = Mockery::mock(ActivityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($collection);

        $this->app->instance(ActivityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/activities/list?ip_address=127.0.0.1", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($activityFiltered->ip_address, $json[0]['ip_address']);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/activities/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_returns_payment_in_activity_list_when_activity_belongs_to_a_payment()
    {
        $user = $this->authenticatedUser();
        $payment = Payment::factory()->create();
        $activity = Activity::factory()->create([
            'exam_attempt_id' => null,
            'user_progress_id' => null,
            'payment_id' => $payment->id,
            'activity_type' => ActivityTypes::CREATE->value,
        ]);

        $service = Mockery::mock(ActivityServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn(new LengthAwarePaginator([$activity], 1, 10, 1));
        $this->app->instance(ActivityServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/activities/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => ['id', 'activity_type', 'exam_attempt', 'user_progress', 'payment']]]);
        $json = $response->json()['data'][0];
        $this->assertEquals(ActivityTypes::CREATE->value, $json['activity_type']);
        $this->assertNull($json['exam_attempt']);
        $this->assertNull($json['user_progress']);
        $this->assertEquals($payment->transaction_id, $json['payment']['transaction_id']);
    }

    #[Test]
    public function it_returns_null_payment_in_activity_list_when_activity_has_no_payment()
    {
        $user = $this->authenticatedUser();
        $activity = Activity::factory()->create(['payment_id' => null]);

        $service = Mockery::mock(ActivityServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn(new LengthAwarePaginator([$activity], 1, 10, 1));
        $this->app->instance(ActivityServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/activities/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $this->assertNull($response->json()['data'][0]['payment']);
    }

    #[Test]
    public function it_fails_list_with_invalid_payment_id()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(ActivityServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(ActivityServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/activities/list?payment_id=abc', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The payment id must be an integer or an array of integers.']);
    }
}
