<?php

namespace Service;

use App\DTO\Service\TrainingServiceDTO;
use App\Enums\TrainingTypes;
use App\Models\Entity;
use App\Models\Training;
use App\Repositories\Contracts\TrainingRepositoryInterface;
use App\Services\Implementation\TrainingService;
use App\Validators\TrainingValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrainingServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_training_list_and_default_paginate_qtd()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->count(15)->create([
            'entity_id' => $entity->id,
        ]);
        $paginated = new LengthAwarePaginator($training->take(10), 10,10,1);

        $dto = TrainingServiceDTO::fromArray([
            'entity_id' => $entity->id,
        ]);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainings')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($training[$key]->id, $data->id);
            $this->assertEquals($training[$key]->name, $data->name);
            $this->assertEquals($training[$key]->price, $data->price);
            $this->assertInstanceOf(Entity::class, $training[$key]->entity);
            $this->assertEquals($training[$key]->entity->id, $data->entity->id);
            $this->assertEquals($training[$key]->entity->name, $data->entity->name);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $training = Training::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($training->take(8), 10,8,1);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainings')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_trainings_by_one_entity_id_list()
    {
        $entity = Entity::factory()->create();
        $trainingFiltered = Training::factory()->create(['entity_id' => $entity->id]);
        Training::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$trainingFiltered]), 10,8,1);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainings')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'entity_id' => $entity->id
        ]);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($trainingFiltered->entity->id, $result->items()[0]->entity->id);
    }

    #[Test]
    public function it_filters_trainings_by_multiple_entity_id_list()
    {
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();
        $training1 = Training::factory()->create(['entity_id' => $entity1->id]);
        $training2 = Training::factory()->create(['entity_id' => $entity2->id]);
        Training::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$training1, $training2]), 10,8,1);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainings')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'entity_id' => [$entity1->id, $entity2->id]
        ]);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($training1->entity->id, $result->items()[0]->entity->id);
        $this->assertEquals($training2->entity->id, $result->items()[1]->entity->id);
    }

    #[Test]
    public function it_fails_filters_trainings_by_entity_id_list()
    {
        $entity = Entity::factory()->create();

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldNotReceive('getTrainings');

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'entity_id' => [$entity->name]
        ]);

        $service = new TrainingService($trainingRepository, new TrainingValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The entity id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_trainings_list_by_one_training_type()
    {
        $trainingFiltered = Training::factory()->create([
            'training_type' => TrainingTypes::TECHNICAL->value
        ]);
        Training::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$trainingFiltered]), 10,8,1);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainings')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'training_type' => TrainingTypes::TECHNICAL->value
        ]);
        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals(TrainingTypes::TECHNICAL->value, $result->items()[0]->training_type->value);
    }

    #[Test]
    public function it_filters_trainings_list_by_multiple_training_types()
    {
        $training1 = Training::factory()->create([
            'name' => 'Alpha Trainings',
            'training_type' => TrainingTypes::TECHNICAL->value
        ]);
        Training::factory()->create(['name' => 'Beta Trainings']);
        $training2 = Training::factory()->create([
            'name' => 'Gamma Trainings',
            'training_type' => TrainingTypes::FINANCIAL->value
        ]);

        $paginated = new LengthAwarePaginator(collect([$training1, $training2]), 10,8,1);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainings')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'training_type' => [TrainingTypes::TECHNICAL->value, TrainingTypes::FINANCIAL->value],
        ]);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals(TrainingTypes::TECHNICAL->value, $result->items()[0]->training_type->value);
        $this->assertEquals(TrainingTypes::FINANCIAL->value, $result->items()[1]->training_type->value);
    }

    #[Test]
    public function it_fails_filters_trainings_list_by_training_type()
    {
        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldNotReceive('getTrainings');

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'training_type' => ['random']
        ]);

        $service = new TrainingService($trainingRepository, new TrainingValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The training type must be a training type or an array of training type.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_training_find_by_id()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainingById')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $data = $service->show($training->id);

        $this->assertEquals($training->id, $data->id);
        $this->assertEquals($training->name, $data->name);
        $this->assertEquals($training->created_at, $data->created_at);
        $this->assertEquals($training->updated_at, $data->updated_at);
        $this->assertInstanceOf(Entity::class, $training->entity);
        $this->assertEquals($training->entity->id, $data->entity->id);
        $this->assertEquals($training->entity->name, $data->entity->name);
    }

    #[Test]
    public function it_returns_for_non_existent_training_find_by_id()
    {
        $randomId = random_int(2,10);
        Training::factory()->create(['id' => 1]);
        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainingById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $this->expectException(ModelNotFoundException::class);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_training_and_returns_correct_structure()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('create')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $dto = TrainingServiceDTO::fromArray([
            'name' => 'Alpha Trainings',
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::FINANCIAL->value
        ]);
        $data = $service->create($dto);

        $this->assertEquals($training->id, $data->id);
        $this->assertEquals($training->name, $data->name);
        $this->assertEquals($training->created_at, $data->created_at);
        $this->assertEquals($training->updated_at, $data->updated_at);
        $this->assertInstanceOf(Entity::class, $training->entity);
        $this->assertEquals($training->entity->id, $data->entity->id);
        $this->assertEquals($training->entity->name, $data->entity->name);
    }

    #[Test]
    public function it_validates_if_entity_exists_on_create()
    {
        $randomId = random_int(2,10);

        $entity = Entity::factory()->create(['id' => 1]);
        Training::factory()->create([
            'entity_id' => $entity->id,
        ]);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldNotReceive('create');

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $dto = TrainingServiceDTO::fromArray([
            'name' => 'Alpha Trainings',
            'entity_id' => $randomId,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_training_and_returns_correct_structure()
    {
        $training = Training::factory()->create();
        $training->name = 'Updated Trainings';
        $training->training_type = TrainingTypes::TECHNICAL->value;

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainingById')
            ->once()
            ->andReturn($training);
        $trainingRepository->shouldReceive('update')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $dto = TrainingServiceDTO::fromArray([
            'name' => 'Updated Trainings',
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);
        $data = $service->update($dto, $training->id);

        $this->assertEquals($training->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
        $this->assertEquals($dto->training_type, $data->training_type->value);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $training = Training::factory()->create();
        $training->name = 'Updated Trainings';

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('getTrainingById')
            ->once()
            ->andReturn($training);
        $trainingRepository->shouldReceive('update')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());
        $dto = TrainingServiceDTO::fromArray([
            'name' => 'Updated Trainings',
        ]);
        $data = $service->update($dto, $training->id);

        $this->assertEquals($training->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
    }

    #[Test]
    public function it_validates_entity_not_exists_update()
    {
        $randomId = random_int(2,10);

        Entity::factory()->create(['id' => 1]);
        $training = Training::factory()->create([
            'id' => 1,
            'entity_id' => 1,
        ]);

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldNotReceive('update');

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $dto = TrainingServiceDTO::fromArray([
            'entity_id' => $randomId,
        ]);
        $service = new TrainingService($trainingRepository, new TrainingValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $training->id);
    }

    #[Test]
    public function it_deletes_training()
    {
        $training = Training::factory()->create();

        $trainingRepository = Mockery::mock(TrainingRepositoryInterface::class);
        $trainingRepository->shouldReceive('delete')
            ->once()
            ->andReturnNull();
        $trainingRepository->shouldReceive('getTrainingById')
            ->once()
            ->andReturn($training);

        $this->app->instance(TrainingRepositoryInterface::class, $trainingRepository);

        $service = new TrainingService($trainingRepository, new TrainingValidator());


        $service->delete($training->id);
    }

}
