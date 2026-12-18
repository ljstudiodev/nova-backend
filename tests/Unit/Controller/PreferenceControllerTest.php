<?php

namespace Controller;

use App\Enums\TrainingTypes;
use App\Models\Entity;
use App\Models\Preference;
use App\Models\User;
use App\Services\Contracts\PreferenceServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class PreferenceControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_preference_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $preference = Preference::factory()->count(15)->create([
            'training_type' => TrainingTypes::FINANCIAL->value
        ]);

        $paginated = new LengthAwarePaginator($preference->take(10), 10,10,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson('/api/preferences/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'user',
                    'entity',
                    'training_type',
                    'extras',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $preference) {
            $this->assertIsInt($preference['id']);
            $this->assertIsString($preference['extras']);
            $this->assertIsString($preference['created_at']);
            $this->assertIsString($preference['updated_at']);
            $this->assertInstanceOf(TrainingTypes::class, TrainingTypes::tryFrom($preference['training_type']));
            $this->assertIsArray($preference['user']);
            $this->assertArrayHasKey('id', $preference['user']);
            $this->assertArrayHasKey('name', $preference['user']);
            $this->assertArrayHasKey('email', $preference['user']);
            $this->assertArrayHasKey('created_at', $preference['user']);
            $this->assertArrayHasKey('updated_at', $preference['user']);
            $this->assertIsArray($preference['entity']);
            $this->assertArrayHasKey('id', $preference['entity']);
            $this->assertArrayHasKey('name', $preference['entity']);
            $this->assertArrayHasKey('logo_path', $preference['entity']);
            $this->assertArrayHasKey('dominant_color', $preference['entity']);
            $this->assertArrayHasKey('secondary_color', $preference['entity']);
            $this->assertArrayHasKey('created_at', $preference['entity']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $preference = Preference::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($preference->take(8), 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson('/api/preferences/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_preferences_by_one_user_id_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();
        $preferenceFiltered = Preference::factory()->create(['user_id' => $userMock->id]);
        Preference::factory()->create(['user_id' => $userMock->id]);

        $paginated = new LengthAwarePaginator([$preferenceFiltered], 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?user_id=$userMock->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($preferenceFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_preferences_by_multiple_user_id_list()
    {
        $user = $this->authenticatedUser();
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();
        $preference1 = Preference::factory()->create(['user_id' => $userMock1->id]);
        $preference2 = Preference::factory()->create(['user_id' => $userMock2->id]);

        $paginated = new LengthAwarePaginator([$preference1, $preference2], 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?user_id[]=$userMock1->id&user_id[]~=$userMock2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($preference1->user->id, $json[0]['user']['id']);
        $this->assertEquals($preference2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_preferences_by_user_id_list()
    {
        $user = $this->authenticatedUser();
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('list');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?user_id[]=$userMock1->name&user_id[]=$userMock2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The user id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_preferences_by_one_entity_id_list()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $preferenceFiltered = Preference::factory()->create(['entity_id' => $entity->id]);
        Preference::factory()->create(['entity_id' => $entity->id]);

        $paginated = new LengthAwarePaginator([$preferenceFiltered], 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?entity_id=$entity->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($preferenceFiltered->entity->id, $json[0]['entity']['id']);
    }

    #[Test]
    public function it_filters_preferences_by_multiple_entity_id_list()
    {
        $user = $this->authenticatedUser();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();
        $preference1 = Preference::factory()->create(['entity_id' => $entity1->id]);
        $preference2 = Preference::factory()->create(['entity_id' => $entity2->id]);

        $paginated = new LengthAwarePaginator([$preference1, $preference2], 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?entity_id[]=$entity1->id&entity_id[]~=$entity2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($preference1->entity->id, $json[0]['entity']['id']);
        $this->assertEquals($preference2->entity->id, $json[1]['entity']['id']);
    }

    #[Test]
    public function it_fails_filters_preferences_by_entity_id_list()
    {
        $user = $this->authenticatedUser();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('list');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?entity_id[]=$entity1->name&entity_id[]=$entity2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The entity id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_preferences_by_one_training_type_list()
    {
        $user = $this->authenticatedUser();
        $preferenceFiltered = Preference::factory()->create(['training_type' => TrainingTypes::TECHNICAL->value]);
        $trainingType = TrainingTypes::TECHNICAL->value;
        Preference::factory()->create(['training_type' => $trainingType]);

        $paginated = new LengthAwarePaginator([$preferenceFiltered], 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?training_type=$trainingType&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($preferenceFiltered->training_type, $json[0]['training_type']);
    }

    #[Test]
    public function it_filters_preferences_by_multiple_training_type_list()
    {
        $user = $this->authenticatedUser();
        $trainingType1 = TrainingTypes::FINANCIAL->value;
        $trainingType2 = TrainingTypes::TECHNICAL->value;
        $preference1 = Preference::factory()->create(['training_type' => $trainingType1]);
        $preference2 = Preference::factory()->create(['training_type' => $trainingType2]);

        $paginated = new LengthAwarePaginator([$preference1, $preference2], 10,8,1);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?training_type[]=$trainingType1&training_type[]~=$trainingType2&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($preference1->training_type, $json[0]['training_type']);
        $this->assertEquals($preference2->training_type, $json[1]['training_type']);
    }

    #[Test]
    public function it_fails_filters_preferences_by_training_type_list()
    {
        $user = $this->authenticatedUser();
        $trainingType1 = 'random';

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('list');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/list?training_type[]=$trainingType1&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The training type must be a training type or an array of training types.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_preference_find_by_id()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $userMock = User::factory()->create();
        $preference = Preference::factory()->create([
            'user_id' => $userMock->id,
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('show')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->getJson("/api/preferences/{$preference->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $preference = $response->json()['data'];

        $this->assertIsInt($preference['id']);
        $this->assertIsString($preference['extras']);
        $this->assertIsString($preference['created_at']);
        $this->assertIsString($preference['updated_at']);
        $this->assertInstanceOf(TrainingTypes::class, TrainingTypes::tryFrom($preference['training_type']));
        $this->assertIsArray($preference['user']);
        $this->assertArrayHasKey('id', $preference['user']);
        $this->assertArrayHasKey('name', $preference['user']);
        $this->assertArrayHasKey('email', $preference['user']);
        $this->assertArrayHasKey('created_at', $preference['user']);
        $this->assertArrayHasKey('updated_at', $preference['user']);
        $this->assertIsArray($preference['entity']);
        $this->assertArrayHasKey('id', $preference['entity']);
        $this->assertArrayHasKey('name', $preference['entity']);
        $this->assertArrayHasKey('logo_path', $preference['entity']);
        $this->assertArrayHasKey('dominant_color', $preference['entity']);
        $this->assertArrayHasKey('secondary_color', $preference['entity']);
        $this->assertArrayHasKey('created_at', $preference['entity']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_preference_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/preferences/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_preference_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL->value;
        $userMock = User::factory()->create();
        $preference = Preference::factory()->create([
            'entity_id' => $entity->id,
            'training_type' => $trainingType,
            'user_id' => $userMock->id,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('create')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'user_id' => $userMock->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);


        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'entity',
                'training_type',
                'extras',
                'created_at',
                'updated_at',
            ]
        ]);

        $preference = $response->json()['data'];

        $this->assertIsInt($preference['id']);
        $this->assertIsString($preference['extras']);
        $this->assertIsString($preference['created_at']);
        $this->assertIsString($preference['updated_at']);
        $this->assertInstanceOf(TrainingTypes::class, TrainingTypes::tryFrom($preference['training_type']));
        $this->assertIsArray($preference['user']);
        $this->assertArrayHasKey('id', $preference['user']);
        $this->assertArrayHasKey('name', $preference['user']);
        $this->assertArrayHasKey('email', $preference['user']);
        $this->assertArrayHasKey('created_at', $preference['user']);
        $this->assertArrayHasKey('updated_at', $preference['user']);
        $this->assertIsArray($preference['entity']);
        $this->assertArrayHasKey('id', $preference['entity']);
        $this->assertArrayHasKey('name', $preference['entity']);
        $this->assertArrayHasKey('logo_path', $preference['entity']);
        $this->assertArrayHasKey('dominant_color', $preference['entity']);
        $this->assertArrayHasKey('secondary_color', $preference['entity']);
        $this->assertArrayHasKey('created_at', $preference['entity']);
    }

    #[Test]
    public function it_validates_user_not_exists_create()
    {
        User::factory()->create(['id' => 99]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'user_id' => 2,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('user_id'), $json['message']);
    }

    #[Test]
    public function it_validates_entity_not_exists_create()
    {
        Entity::factory()->create(['id' => 1]);

        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'user_id' => $mockUser->id,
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
    public function it_validates_training_type_not_exists_create()
    {
        $mockUser = User::factory()->create();

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'training_type' => 'random',
            'user_id' => $mockUser->id,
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
    public function it_validates_unique_index_training_type_user_id_create()
    {
        $mockUser = User::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL->value;
        Preference::factory()->create([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'training_type' => $trainingType,
            'user_id' => $mockUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('training_type'), $json['message']);
    }

    #[Test]
    public function it_validates_unique_index_entity_id_user_id_create()
    {
        $mockUser = User::factory()->create();
        $entity = Entity::factory()->create();
        Preference::factory()->create([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'entity_id' => $entity->id,
            'user_id' => $mockUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('entity_id'), $json['message']);
    }

    #[Test]
    public function it_updates_preference_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $entityOld = Entity::factory()->create();
        $entityNew = Entity::factory()->create();
        $userMock = User::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL->value;
        $preference = Preference::factory()->create([
            'entity_id' => $entityOld->id,
            'training_type' => TrainingTypes::FINANCIAL->value,
            'user_id' => $userMock->id,
        ]);
        $preference->training_type = $trainingType;
        $preference->entity_id = $entityNew->id;

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('update')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/preferences/{$preference->id}", [
            'user_id' => $userMock->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'entity',
                'training_type',
                'extras',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals($entityNew->id, $json['entity']['id']);
        $this->assertEquals($trainingType, $json['training_type']);
        $this->assertEquals($userMock->id, $json['user']['id']);
    }

    #[Test]
    public function it_validates_user_not_exists_update()
    {
        User::factory()->create();

        $user = $this->authenticatedUser();
        $preference = Preference::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('update');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->patchJson("/api/preferences/$preference->id", [
            'user_id' => 99,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('user_id'), $json['message']);
    }

    #[Test]
    public function it_validates_entity_not_exists_update()
    {
        $userMock = User::factory()->create();
        Entity::factory()->create(['id' => 1]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'user_id' => $userMock->id,
            'entity_id' => 2,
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
        $mockUser = User::factory()->create(['id' => 99]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/create', [
            'training_type' => 'random',
            'user_id' => $mockUser->id,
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
    public function it_validates_unique_index_training_type_user_id_update()
    {
        $mockUser = User::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL->value;
        Preference::factory()->create([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]);

        $preference = Preference::factory()->create();

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('update');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->patchJson("/api/preferences/$preference->id", [
            'training_type' => $trainingType,
            'user_id' => $mockUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('training_type'), $json['message']);
    }

    #[Test]
    public function it_validates_unique_index_entity_id_user_id_update()
    {
        $mockUser = User::factory()->create();
        $entity = Entity::factory()->create();
        Preference::factory()->create([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]);
        $preference = Preference::factory()->create();

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('create');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->patchJson("/api/preferences/$preference->id", [
            'entity_id' => $entity->id,
            'user_id' => $mockUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('entity_id'), $json['message']);
    }

    #[Test]
    public function it_ignores_own_unique_index_training_type_and_updates()
    {
        $mockUser = User::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL->value;
        $preference = Preference::factory()->create([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('update')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->patchJson("/api/preferences/$preference->id", [
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_ignores_own_unique_index_entity_id_and_updates()
    {
        $mockUser = User::factory()->create();
        $entity = Entity::factory()->create();
        $preference = Preference::factory()->create([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]);

        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('update')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->patchJson("/api/preferences/$preference->id", [
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_deletes_preference_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $preference = Preference::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('delete')->once();

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->deleteJson("/api/preferences/{$preference->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/preferences/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/preferences/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/preferences/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/preferences/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_returns_training_types()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->getJson('/api/preferences/training-types', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data'
        ]);

        $data = $response->json()['data'];
        $this->assertIsArray($data);
        $this->assertCount(6, $data);

        $expectedValues = [
            TrainingTypes::COMMERCIAL->value,
            TrainingTypes::TECHNICAL->value,
            TrainingTypes::OPERATIONS->value,
            TrainingTypes::FINANCIAL->value,
            TrainingTypes::MARKETING->value,
            TrainingTypes::COMMUNICATION->value,
        ];

        foreach ($expectedValues as $expectedValue) {
            $this->assertContains($expectedValue, array_map(fn($item) => $item['value'] ?? $item, $data));
        }
    }

    #[Test]
    public function it_requires_authentication_for_training_types()
    {
        $response = $this->getJson('/api/preferences/training-types', [
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(401);
    }

    #[Test]
    public function it_creates_batch_of_preferences_with_training_types()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $preference1 = Preference::factory()->make([
            'user_id' => $targetUser->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
            'entity_id' => null,
        ]);
        $preference2 = Preference::factory()->make([
            'user_id' => $targetUser->id,
            'training_type' => TrainingTypes::FINANCIAL->value,
            'entity_id' => null,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference1, $preference2]));

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'training_types' => [TrainingTypes::TECHNICAL->value, TrainingTypes::FINANCIAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'user',
                    'entity',
                    'training_type',
                    'extras',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertCount(2, $json);
    }

    #[Test]
    public function it_creates_batch_of_preferences_with_entity_ids()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        $preference1 = Preference::factory()->create([
            'user_id' => $targetUser->id,
            'entity_id' => $entity1->id,
            'training_type' => null,
        ]);
        $preference2 = Preference::factory()->create([
            'user_id' => $targetUser->id,
            'entity_id' => $entity2->id,
            'training_type' => null,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference1, $preference2]));

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'entity_ids' => [$entity1->id, $entity2->id],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($entity1->id, $json[0]['entity']['id']);
        $this->assertEquals($entity2->id, $json[1]['entity']['id']);
    }

    #[Test]
    public function it_creates_batch_of_preferences_with_both_training_types_and_entity_ids()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $entity = Entity::factory()->create();

        $preference1 = Preference::factory()->make([
            'user_id' => $targetUser->id,
            'training_type' => TrainingTypes::MARKETING->value,
            'entity_id' => null,
        ]);
        $preference2 = Preference::factory()->create([
            'user_id' => $targetUser->id,
            'entity_id' => $entity->id,
            'training_type' => null,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference1, $preference2]));

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'training_types' => [TrainingTypes::MARKETING->value],
            'entity_ids' => [$entity->id],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertCount(2, $json);
    }

    #[Test]
    public function it_requires_authentication_for_batch_create()
    {
        $response = $this->postJson('/api/preferences/batch', [
            'user_id' => 1,
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        $response->assertStatus(401);
    }

    #[Test]
    public function it_validates_user_id_required_for_batch_create()
    {
        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('createBatch');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingRequiredField('user_id'), $json['message']);
    }

    #[Test]
    public function it_validates_user_id_exists_for_batch_create()
    {
        $user = $this->authenticatedUser();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('createBatch');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => 99999,
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('user_id'), $json['message']);
    }

    #[Test]
    public function it_validates_training_types_or_entity_ids_required_for_batch_create()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('createBatch');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_invalid_training_type_for_batch_create()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('createBatch');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'training_types' => ['invalid_type'],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_entity_id_exists_for_batch_create()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldNotReceive('createBatch');

        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'entity_ids' => [99999],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertStringContainsString('entity_ids.0', $json['message']);
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_create(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();
        $preference = Preference::factory()->create(['user_id' => $student->id]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn($preference);
        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($student)->postJson('/api/preferences/create', [
            'user_id' => $otherUser->id,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_create(): void
    {
        $admin = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $targetUser = User::factory()->withRole(\App\Enums\RoleNames::STUDENT->value)->create();
        $preference = Preference::factory()->create(['user_id' => $targetUser->id]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->user_id === $targetUser->id;
            })
            ->andReturn($preference);
        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($admin)->postJson('/api/preferences/create', [
            'user_id' => $targetUser->id,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_list(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($student)->getJson("/api/preferences/list?user_id={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_list(): void
    {
        $admin = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->user_id === $targetUser->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(PreferenceServiceInterface::class, $preferenceService);

        $response = $this->actingAs($admin)->getJson("/api/preferences/list?user_id={$targetUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }
}
