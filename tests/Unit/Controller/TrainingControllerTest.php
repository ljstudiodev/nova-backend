<?php

namespace Controller;

use App\Enums\TrainingTypes;
use App\Http\Resources\TrainingResource;
use App\Models\Entity;
use App\Models\Training;
use App\Services\Contracts\TrainingServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TrainingControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_training_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->count(15)->create([
            'entity_id' => $entity->id,
        ]);
        $paginated = new LengthAwarePaginator($training->take(10), 10,10,1);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/trainings/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'training_type',
                    'entity',
                    'created_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $training) {
            $this->assertIsInt($training['id']);
            $this->assertIsString($training['name']);
            $this->assertIsString($training['training_type']);
            $this->assertIsString($training['created_at']);
            $this->assertIsArray($training['entity']);
            $this->assertArrayHasKey('id', $training['entity']);
            $this->assertArrayHasKey('name', $training['entity']);
            $this->assertArrayHasKey('logo_path', $training['entity']);
            $this->assertArrayHasKey('created_at', $training['entity']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $training = Training::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($training->take(8), 10,8,1);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson('/api/trainings/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_training_by_one_entity_id_list()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $trainingFiltered = Training::factory()->create(['entity_id' => $entity->id]);
        Training::factory()->create();

        $paginated = new LengthAwarePaginator([$trainingFiltered], 10,8,1);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson("/api/trainings/list?entity_id=$entity->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($trainingFiltered->entity->id, $json[0]['entity']['id']);
    }

    #[Test]
    public function it_filters_training_by_multiple_entity_id_list()
    {
        $user = $this->authenticatedUser();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();
        $training1 = Training::factory()->create(['entity_id' => $entity1->id]);
        $training2 = Training::factory()->create(['entity_id' => $entity2->id]);
        Training::factory()->create();

        $paginated = new LengthAwarePaginator([$training1, $training2], 10,8,1);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson("/api/trainings/list?entity_id[]=$entity1->id&entity_id[]=$entity2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($training1->entity->id, $json[0]['entity']['id']);
        $this->assertEquals($training2->entity->id, $json[1]['entity']['id']);
    }

    #[Test]
    public function it_fails_filters_training_by_entity_id_list()
    {
        $user = $this->authenticatedUser();
        $entity1 = Entity::factory()->create();
        Training::factory()->create();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('list');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson("/api/trainings/list?entity_id=$entity1->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The entity id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_training_by_one_training_type_list()
    {
        $user = $this->authenticatedUser();
        $trainingType = TrainingTypes::FINANCIAL;
        $trainingFiltered = Training::factory()->create(['training_type' => $trainingType->value]);
        Training::factory()->create();

        $paginated = new LengthAwarePaginator([$trainingFiltered], 10,8,1);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson("/api/trainings/list?training_type=$trainingType->value&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($trainingFiltered->training_type->value, $json[0]['training_type']);
    }

    #[Test]
    public function it_filters_training_by_multiple_training_types_list()
    {
        $user = $this->authenticatedUser();
        $trainingType1 = TrainingTypes::FINANCIAL;
        $trainingType2 = TrainingTypes::TECHNICAL;
        $training1 = Training::factory()->create(['training_type' => $trainingType1->value]);
        $training2 = Training::factory()->create(['training_type' => $trainingType2->value]);
        Training::factory()->create();

        $paginated = new LengthAwarePaginator([$training1, $training2], 10,8,1);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson("/api/trainings/list?training_type[]=$trainingType1->value&training_type[]=$trainingType2->value&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($training1->training_type->value, $json[0]['training_type']);
        $this->assertEquals($training2->training_type->value, $json[1]['training_type']);
    }

    #[Test]
    public function it_fails_filters_training_by_training_types_list()
    {
        $user = $this->authenticatedUser();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('list');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->getJson("/api/trainings/list?training_type[]=Random&training_type[]=Random123&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The training type must be a training type or an array of training types.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_training_find_by_id()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('show')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/trainings/{$training->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['training_type']);
        $this->assertIsString($json['created_at']);
        $this->assertIsArray($json['entity']);
        $this->assertArrayHasKey('id', $json['entity']);
        $this->assertArrayHasKey('name', $json['entity']);
        $this->assertArrayHasKey('logo_path', $json['entity']);
        $this->assertArrayHasKey('created_at', $json['entity']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_training_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/trainings/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_training_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        Entity::factory()->create(['id' => 1]);
        $training = Training::factory()->create();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('create')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/trainings/create', [
            'name' => 'New Training',
            'entity_id' => 1,
            'training_type' => TrainingTypes::COMMERCIAL,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'training_type',
                'entity',
                'created_at',
            ]
        ]);
        $response->assertJsonFragment(['name' => $training->name]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['training_type']);
        $this->assertIsString($json['created_at']);
        $this->assertIsArray($json['entity']);
        $this->assertArrayHasKey('id', $json['entity']);
        $this->assertArrayHasKey('name', $json['entity']);
        $this->assertArrayHasKey('logo_path', $json['entity']);
        $this->assertArrayHasKey('created_at', $json['entity']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('create');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->postJson('/api/trainings/create', [
            'entity_id' => $entity->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_entity_not_exists_create()
    {
        Entity::factory()->create(['id' => 1]);
        $user = $this->authenticatedUser();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('create');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->postJson('/api/trainings/create', [
            'name' => 'New Course',
            'entity_id' => 2,
            'training_type' => TrainingTypes::TECHNICAL
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('entity_id'), $json['message']);
    }

    #[Test]
    public function it_validates_training_type_not_exists_create()
    {
        Entity::factory()->create(['id' => 1]);

        $user = $this->authenticatedUser();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('create');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->postJson('/api/trainings/create', [
            'name' => 'New Course',
            'entity_id' => 1,
            'training_type' => 'random'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('training_type'), $json['message']);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        Entity::factory()->create(['id' => 1]);
        Training::factory()->create(['name' => 'New Training']);
        $user = $this->authenticatedUser();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('create');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->postJson('/api/trainings/create', [
            'name' => 'New Training',
            'entity_id' => 1,
            'training_type' => TrainingTypes::TECHNICAL
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('name'), $json['message']);
    }

    #[Test]
    public function it_updates_training_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $training = Training::factory()->create([
            'name' => 'Training Old',
            'training_type' => TrainingTypes::TECHNICAL,
        ]);
        $training->name = 'Training Update';
        $training->training_type = TrainingTypes::FINANCIAL;

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('update')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/trainings/{$training->id}", [
            'name' => 'Training Update',
            'training_type' => TrainingTypes::FINANCIAL
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'training_type',
                'entity',
                'created_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Training Update', $json['name']);
        $this->assertEquals(TrainingTypes::FINANCIAL, TrainingTypes::from($json['training_type']));
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $user = $this->authenticatedUser();
        $training = Training::factory()->create([
            'name' => 'Training Old',
            'training_type' => TrainingTypes::TECHNICAL,
        ]);
        $training->training_type = TrainingTypes::FINANCIAL;

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('update')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/trainings/{$training->id}", [
            'name' => 'Training Update',
            'training_type' => TrainingTypes::FINANCIAL
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => 'Training Old']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Training Old', $json['name']);
        $this->assertEquals(TrainingTypes::FINANCIAL, TrainingTypes::tryFrom($json['training_type']));
    }

    #[Test]
    public function it_validates_entity_not_exists_update()
    {
        $entity = Entity::factory()->create(['id' => 1]);
        $training = Training::factory()->create([
            'id' => 1,
            'entity_id' => $entity->id,
        ]);
        $user = $this->authenticatedUser();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('update');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->patchJson("/api/trainings/{$training->id}", [
            'entity_id' => 2
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('entity_id'), $json['message']);
    }

    #[Test]
    public function it_validates_training_type_not_exists_update()
    {
        $entity = Entity::factory()->create(['id' => 1]);
        $training = Training::factory()->create([
            'name' => 'Old Training',
            'entity_id' => $entity->id,
        ]);

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('update');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->patchJson("/api/trainings/{$training->id}", [
            'name' => 'New Training',
            'entity_id' => 1,
            'training_type' => 'random'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('training_type'), $json['message']);
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        Entity::factory()->create(['id' => 1]);
        Training::factory()->create(['name' => 'Existent Training']);
        $training = Training::factory()->create(['name' => 'New Training']);
        $user = $this->authenticatedUser();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldNotReceive('update');

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->patchJson("/api/trainings/{$training->id}", [
            'name' => 'Existent Training',
            'entity_id' => 1,
            'training_type' => TrainingTypes::TECHNICAL
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('name'), $json['message']);
    }

    #[Test]
    public function it_deletes_training_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $training = Training::factory()->create();

        $trainingService = Mockery::mock(TrainingServiceInterface::class);
        $trainingService->shouldReceive('delete')->once();

        $this->app->instance(TrainingServiceInterface::class, $trainingService);

        $response = $this->actingAs($user)->deleteJson("/api/trainings/{$training->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/trainings/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/trainings/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/trainings/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/trainings/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
