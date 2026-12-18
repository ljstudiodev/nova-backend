<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Training;
use App\Models\User;
use App\Services\Contracts\Course\CoursesByUserPreferenceServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursesByUserPreferenceControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure()
    {
        $user    = $this->authenticatedUser();
        $entity  = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);

        $course1 = Course::factory()->create(['training_id' => $training->id]);
        $course2 = Course::factory()->create(['training_id' => $training->id]);
        $course3 = Course::factory()->create(['training_id' => $training->id]);

        $paginated = new LengthAwarePaginator([$course1, $course2, $course3], 3, 10, 1);

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/by-user-preferences?user_id={$user->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'price',
                    'dependency',
                    'training',
                    'created_by',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(3, $json);
        $this->assertEquals($course1->id, $json[0]['id']);
        $this->assertEquals($course2->id, $json[1]['id']);
        $this->assertEquals($course3->id, $json[2]['id']);
    }

    #[Test]
    public function it_returns_correct_pagination()
    {
        $user    = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 2, 5, 1);

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/by-user-preferences?user_id={$user->id}&perPage=5", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
    }

    #[Test]
    public function it_validates_user_id_is_required()
    {
        $user    = $this->authenticatedUser();

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/courses/by-user-preferences', [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_user_id_must_exist()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/courses/by-user-preferences?user_id=99999', [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals(
            $this->invalidFieldMessage('user_id'),
            $response->json()['data']['message']
        );
    }

    #[Test]
    public function it_validates_order_column_must_be_valid()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson("/api/courses/by-user-preferences?user_id={$user->id}&orderColumn=invalid", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_injects_own_user_id_for_non_admin_non_developer()
    {
        // Trainer, Student, Manager, Director não podem escolher user_id — prepareForValidation injeta Auth::id()
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course  = Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course], 1, 10, 1);

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        // Mesmo enviando outro user_id na query, o merge sobrescreve com Auth::id()
        $otherUser = User::factory()->create();
        $response = $this->actingAs($student)->getJson("/api/courses/by-user-preferences?user_id={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_allows_developer_to_pass_any_user_id()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $otherUser = User::factory()->create();
        $course    = Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course], 1, 10, 1);

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        // Developer envia user_id de outro usuário — sem merge, valor é respeitado
        $response = $this->actingAs($developer)->getJson("/api/courses/by-user-preferences?user_id={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_allows_admin_to_pass_any_user_id()
    {
        $admin     = $this->authenticatedUser(RoleNames::ADMIN->value);
        $otherUser = User::factory()->create();
        $course    = Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course], 1, 10, 1);

        $service = Mockery::mock(CoursesByUserPreferenceServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CoursesByUserPreferenceServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        // Admin envia user_id de outro usuário — sem merge, valor é respeitado
        $response = $this->actingAs($admin)->getJson("/api/courses/by-user-preferences?user_id={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_returns_401_when_unauthenticated()
    {
        $this->getJson('/api/courses/by-user-preferences?user_id=1', [
            'Accept' => 'application/json',
        ])->assertStatus(401);
    }
}
