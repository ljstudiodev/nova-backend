<?php

namespace Service;

use App\DTO\Service\Preference\PreferenceBatchServiceDTO;
use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\Enums\TrainingTypes;
use App\Models\Entity;
use App\Models\Preference;
use App\Models\User;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Services\Implementation\PreferenceService;
use App\Validators\PreferenceValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferenceServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_preference_list_and_default_paginate_qtd()
    {
        $preference = Preference::factory()->count(15)->create();

        $paginated = new LengthAwarePaginator($preference->take(10), 10,10,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')->once()->andReturn($paginated);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $dto = PreferenceServiceDTO::fromArray([]);
        $result = $preferenceService->list($dto);

        $items = $result->items();
        $this->assertIsArray($items);
        $this->assertCount(10, $items);
        foreach ($items as $k => $item) {
            $this->assertEquals($preference[$k]->id, $item['id']);
            $this->assertEquals($preference[$k]->extras, $item['extras']);
            $this->assertEquals($preference[$k]->created_at, $item['created_at']);
            $this->assertEquals($preference[$k]->updated_at, $item['updated_at']);
            $this->assertEquals($preference[$k]->training_type, $item['training_type']);
            $this->assertEquals($preference[$k]->user->id, $item['user']['id']);
            $this->assertEquals($preference[$k]->user->name, $item['user']['name']);
            $this->assertEquals($preference[$k]->user->customer_id, $item['user']['customer_id']);
            $this->assertEquals($preference[$k]->user->email, $item['user']['email']);
            $this->assertEquals($preference[$k]->user->created_at, $item['user']['created_at']);
            $this->assertEquals($preference[$k]->user->updated_at, $item['user']['updated_at']);
            $this->assertEquals($preference[$k]->entity->id, $item['entity']['id']);
            $this->assertEquals($preference[$k]->entity->name, $item['entity']['name']);
            $this->assertEquals($preference[$k]->entity->logo, $item['entity']['logo']);
            $this->assertEquals($preference[$k]->entity->dominant_color, $item['entity']['dominant_color']);
            $this->assertEquals($preference[$k]->entity->secondary_color, $item['entity']['secondary_color']);
            $this->assertEquals($preference[$k]->entity->created_at, $item['entity']['created_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $preference = Preference::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($preference->take(8), 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'perPage' => 8
        ]));

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_preferences_by_one_user_id_list()
    {
        $userMock = User::factory()->create();
        $preferenceFiltered = Preference::factory()->create(['user_id' => $userMock->id]);
        Preference::factory()->create();

        $paginated = new LengthAwarePaginator([$preferenceFiltered], 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'user_id' => $userMock->id,
        ]));

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($preferenceFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_preferences_by_multiple_user_id_list()
    {
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();
        $preference1 = Preference::factory()->create(['user_id' => $userMock1->id]);
        $preference2 = Preference::factory()->create(['user_id' => $userMock2->id]);

        $paginated = new LengthAwarePaginator([$preference1, $preference2], 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'user_id' => [$userMock1->id, $userMock2->id],
        ]));

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($preference1->user->id, $json[0]['user']['id']);
        $this->assertEquals($preference2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_preferences_by_user_id_list()
    {
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('getPreferences');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id must be an integer or an array of integers.');
        $preferenceService->list(PreferenceServiceDTO::fromArray([
            'user_id' => [$userMock1->id, $userMock2->name],
        ]));
    }

    #[Test]
    public function it_filters_preferences_by_one_entity_id_list()
    {
        $entity = Entity::factory()->create();
        $preferenceFiltered = Preference::factory()->create(['entity_id' => $entity->id]);
        Preference::factory()->create(['entity_id' => $entity->id]);

        $paginated = new LengthAwarePaginator([$preferenceFiltered], 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'entity_id' => $entity->id,
        ]));

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($preferenceFiltered->entity->id, $json[0]['entity']['id']);
    }

    #[Test]
    public function it_filters_preferences_by_multiple_entity_id_list()
    {
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();
        $preference1 = Preference::factory()->create(['entity_id' => $entity1->id]);
        $preference2 = Preference::factory()->create(['entity_id' => $entity2->id]);

        $paginated = new LengthAwarePaginator([$preference1, $preference2], 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'entity_id' => [$entity1->id, $entity2->id],
        ]));

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($preference1->entity->id, $json[0]['entity']['id']);
        $this->assertEquals($preference2->entity->id, $json[1]['entity']['id']);
    }

    #[Test]
    public function it_fails_filters_preferences_by_entity_id_list()
    {
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('getPreferences');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The entity id must be an integer or an array of integers.');
        $preferenceService->list(PreferenceServiceDTO::fromArray([
            'entity_id' => [$entity1->id, $entity2->name],
        ]));
    }

    #[Test]
    public function it_filters_preferences_by_one_training_type_list()
    {
        $preferenceFiltered = Preference::factory()->create(['training_type' => TrainingTypes::TECHNICAL->value]);
        $trainingType = TrainingTypes::TECHNICAL->value;
        Preference::factory()->create(['training_type' => $trainingType]);

        $paginated = new LengthAwarePaginator([$preferenceFiltered], 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'training_type' => $trainingType,
        ]));

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($preferenceFiltered->training_type, $json[0]['training_type']);
    }

    #[Test]
    public function it_filters_preferences_by_multiple_training_type_list()
    {
        $trainingType1 = TrainingTypes::FINANCIAL->value;
        $trainingType2 = TrainingTypes::TECHNICAL->value;
        $preference1 = Preference::factory()->create(['training_type' => $trainingType1]);
        $preference2 = Preference::factory()->create(['training_type' => $trainingType2]);

        $paginated = new LengthAwarePaginator([$preference1, $preference2], 10,8,1);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferences')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->list(PreferenceServiceDTO::fromArray([
            'training_type' => [TrainingTypes::FINANCIAL->value, TrainingTypes::TECHNICAL->value]
        ]));

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($preference1->training_type, $json[0]['training_type']);
        $this->assertEquals($preference2->training_type, $json[1]['training_type']);
    }

    #[Test]
    public function it_fails_filters_preferences_by_training_type_list()
    {
        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('getPreferences');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The training type must be a training type or an array of training type.');
        $preferenceService->list(PreferenceServiceDTO::fromArray([
            'training_type' => ['random']
        ]));
    }

    #[Test]
    public function it_returns_correct_data_types_for_preference_find_by_id()
    {
        $entity = Entity::factory()->create();
        $userMock = User::factory()->create();
        $preference = Preference::factory()->create([
            'user_id' => $userMock->id,
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferenceById')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->show($preference->id);

        $this->assertEquals($preference->id, $result->id);
        $this->assertEquals($preference->extras, $result->extras);
        $this->assertEquals($preference->created_at, $result->created_at);
        $this->assertEquals($preference->updated_at, $result->updated_at);
        $this->assertEquals($preference->training_type, $result->training_type);
        $this->assertEquals($preference->user->id, $result->user->id);
        $this->assertEquals($preference->user->name, $result->user->name);
        $this->assertEquals($preference->user->customer_id, $result->user->customer_id);
        $this->assertEquals($preference->user->email, $result->user->email);
        $this->assertEquals($preference->user->created_at, $result->user->created_at);
        $this->assertEquals($preference->user->updated_at, $result->user->updated_at);
        $this->assertEquals($preference->entity->id, $result->entity->id);
        $this->assertEquals($preference->entity->name, $result->entity->name);
        $this->assertEquals($preference->entity->logo, $result->entity->logo);
        $this->assertEquals($preference->entity->dominant_color, $result->entity->dominant_color);
        $this->assertEquals($preference->entity->secondary_color, $result->entity->secondary_color);
        $this->assertEquals($preference->entity->created_at, $result->entity->created_at);
    }

    #[Test]
    public function it_returns_404_for_non_existent_preference_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferenceById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $this->expectException(ModelNotFoundException::class);
        $preferenceService->show($randomId);
    }

    #[Test]
    public function it_creates_preference_and_returns_correct_structure()
    {
        $entity = Entity::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL;
        $userMock = User::factory()->create();
        $preference = Preference::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('create')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->create(PreferenceServiceDTO::fromArray([
            'training_type' => $trainingType->value,
            'user_id' => $userMock->id,
            'entity_id' => $entity->id,
        ]));

        $this->assertEquals($preference->id, $result->id);
        $this->assertEquals($preference->extras, $result->extras);
        $this->assertEquals($preference->created_at, $result->created_at);
        $this->assertEquals($preference->updated_at, $result->updated_at);
        $this->assertEquals($preference->training_type, $result->training_type);
        $this->assertEquals($preference->user->id, $result->user->id);
        $this->assertEquals($preference->user->name, $result->user->name);
        $this->assertEquals($preference->user->customer_id, $result->user->customer_id);
        $this->assertEquals($preference->user->email, $result->user->email);
        $this->assertEquals($preference->user->created_at, $result->user->created_at);
        $this->assertEquals($preference->user->updated_at, $result->user->updated_at);
        $this->assertEquals($preference->entity->id, $result->entity->id);
        $this->assertEquals($preference->entity->name, $result->entity->name);
        $this->assertEquals($preference->entity->logo, $result->entity->logo);
        $this->assertEquals($preference->entity->dominant_color, $result->entity->dominant_color);
        $this->assertEquals($preference->entity->secondary_color, $result->entity->secondary_color);
        $this->assertEquals($preference->entity->created_at, $result->entity->created_at);
    }

    #[Test]
    public function it_validates_user_not_exists_create()
    {
        User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $this->expectException(ValidationException::class);
        $preferenceService->create(PreferenceServiceDTO::fromArray([
            'user_id' => 99,
        ]));
    }

    #[Test]
    public function it_validates_entity_not_exists_create()
    {
        Entity::factory()->create();

        $mockUser = User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->create(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'entity_id' => 99,
        ]));
    }

    #[Test]
    public function it_validates_training_type_not_exists_create()
    {
        $mockUser = User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->create(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'training_type' => 'random',
        ]));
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

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->create(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]));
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

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->create(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]));
    }

    #[Test]
    public function it_updates_preference_and_returns_correct_structure()
    {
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

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferenceById')
            ->once()
            ->andReturn($preference);
        $preferenceRepository->shouldReceive('update')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $result = $preferenceService->update(PreferenceServiceDTO::fromArray([
            'training_type' => $trainingType,
            'user_id' => $userMock->id,
            'entity_id' => $entityNew->id,
        ]), $preference->id);


        $this->assertEquals($preference->id, $result->id);
        $this->assertEquals($entityNew->id, $result->entity->id);
        $this->assertEquals($preference->training_type, $result->training_type);
        $this->assertEquals($userMock->id, $result->user->id);
    }

    #[Test]
    public function it_validates_user_not_exists_update()
    {
        User::factory()->create();

        $preference = Preference::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('update');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => 99,
        ]), $preference->id);
    }

    #[Test]
    public function it_validates_entity_not_exists_update()
    {
        $userMock = User::factory()->create();
        Entity::factory()->create(['id' => 1]);
        $preference = Preference::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => $userMock->id,
            'entity_id' => 99,
        ]), $preference->id);
    }

    #[Test]
    public function it_validates_training_type_not_exists_update()
    {
        $mockUser = User::factory()->create();
        $preference = Preference::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'training_type' => 'random',
        ]), $preference->id);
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

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('update');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]), $preference->id);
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

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('create');

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());
        $this->expectException(ValidationException::class);
        $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]), $preference->id);
    }

    #[Test]
    public function it_ignores_own_unique_index_training_type_on_update()
    {
        $mockUser = User::factory()->create();
        $trainingType = TrainingTypes::TECHNICAL->value;
        $preference = Preference::factory()->create([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferenceById')
            ->once()
            ->andReturn($preference);
        $preferenceRepository->shouldReceive('update')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        // Atualizar o mesmo registro com o mesmo training_type do mesmo usuário deve passar
        $result = $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'training_type' => $trainingType,
        ]), $preference->id);

        $this->assertEquals($preference->id, $result->id);
        $this->assertEquals($trainingType, $result->training_type);
    }

    #[Test]
    public function it_ignores_own_unique_index_entity_id_on_update()
    {
        $mockUser = User::factory()->create();
        $entity = Entity::factory()->create();
        $preference = Preference::factory()->create([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferenceById')
            ->once()
            ->andReturn($preference);
        $preferenceRepository->shouldReceive('update')
            ->once()
            ->andReturn($preference);

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        // Atualizar o mesmo registro com o mesmo entity_id do mesmo usuário deve passar
        $result = $preferenceService->update(PreferenceServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'entity_id' => $entity->id,
        ]), $preference->id);

        $this->assertEquals($preference->id, $result->id);
        $this->assertEquals($entity->id, $result->entity->id);
    }

    #[Test]
    public function it_deletes_preference()
    {
        $preference = Preference::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferenceById')->once()->andReturn($preference);
        $preferenceRepository->shouldReceive('delete')->once();

        $this->app->instance(PreferenceRepositoryInterface::class, $preferenceRepository);

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());


        $preferenceService->delete($preference->id);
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
    public function it_creates_batch_of_preferences_with_training_types()
    {
        $user = User::factory()->create();
        $trainingTypes = [TrainingTypes::TECHNICAL->value, TrainingTypes::FINANCIAL->value];

        $preference1 = Preference::factory()->make([
            'user_id' => $user->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
            'entity_id' => null,
        ]);
        $preference2 = Preference::factory()->make([
            'user_id' => $user->id,
            'training_type' => TrainingTypes::FINANCIAL->value,
            'entity_id' => null,
        ]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference1, $preference2]));

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $dto = PreferenceBatchServiceDTO::fromArray([
            'user_id' => $user->id,
            'training_types' => $trainingTypes,
            'entity_ids' => [],
        ]);

        $result = $preferenceService->createBatch($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(2, $result);
    }

    #[Test]
    public function it_creates_batch_of_preferences_with_entity_ids()
    {
        $user = User::factory()->create();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        $preference1 = Preference::factory()->make([
            'user_id' => $user->id,
            'entity_id' => $entity1->id,
            'training_type' => null,
        ]);
        $preference2 = Preference::factory()->make([
            'user_id' => $user->id,
            'entity_id' => $entity2->id,
            'training_type' => null,
        ]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference1, $preference2]));

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $dto = PreferenceBatchServiceDTO::fromArray([
            'user_id' => $user->id,
            'training_types' => [],
            'entity_ids' => [$entity1->id, $entity2->id],
        ]);

        $result = $preferenceService->createBatch($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(2, $result);
    }

    #[Test]
    public function it_creates_batch_of_preferences_with_both_training_types_and_entity_ids()
    {
        $user = User::factory()->create();
        $entity = Entity::factory()->create();
        $trainingType = TrainingTypes::MARKETING->value;

        $preference1 = Preference::factory()->make([
            'user_id' => $user->id,
            'training_type' => $trainingType,
            'entity_id' => null,
        ]);
        $preference2 = Preference::factory()->make([
            'user_id' => $user->id,
            'entity_id' => $entity->id,
            'training_type' => null,
        ]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference1, $preference2]));

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $dto = PreferenceBatchServiceDTO::fromArray([
            'user_id' => $user->id,
            'training_types' => [$trainingType],
            'entity_ids' => [$entity->id],
        ]);

        $result = $preferenceService->createBatch($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(2, $result);
    }

    #[Test]
    public function it_creates_empty_batch_when_no_training_types_or_entity_ids()
    {
        $user = User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('createBatch')
            ->once()
            ->with([])
            ->andReturn(collect([]));

        $preferenceService = new PreferenceService($preferenceRepository, new PreferenceValidator());

        $dto = PreferenceBatchServiceDTO::fromArray([
            'user_id' => $user->id,
            'training_types' => [],
            'entity_ids' => [],
        ]);

        $result = $preferenceService->createBatch($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(0, $result);
    }
}
