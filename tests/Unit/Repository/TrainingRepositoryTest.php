<?php

namespace Repository;

use App\DTO\Repository\TrainingRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TrainingTypes;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Implementation\TrainingRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrainingRepositoryTest extends TestCase
{
    private TrainingRepository $repository;

    protected function setUp(): void{
        parent::setUp();
        $this->repository = app()->make(TrainingRepository::class);
    }

    #[Test]
    public function it_creates_training()
    {
        $entity = Entity::factory()->create();
        $dto = TrainingRepositoryDTO::fromArray([
            'name' => 'Test Training',
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::COMMERCIAL->value
        ]);

        $training = $this->repository->create($dto);

        $this->assertInstanceOf(Training::class, $training);
        $this->assertEquals($dto->name, $training->name);
        $this->assertEquals($dto->entity_id, $training->entity_id);
        $this->assertEquals($dto->training_type, $training->training_type->value);
        $this->assertDatabaseHas('trainings', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_trainings_by_name()
    {
        Training::factory()->create(['name' => 'Alpha Training']);
        Training::factory()->create(['name' => 'Beta Training']);
        Training::factory()->create(['name' => 'Gamma Training']);

        $dto = TrainingRepositoryDTO::fromArray([
            'name' => 'Alpha Training',
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(1, $trainings->total());
        $this->assertCount(1, $trainings->items());
        $this->assertEquals($dto->name, $trainings->first()->name);
    }

    #[Test]
    public function it_gets_trainings_by_one_training_type()
    {
        Training::factory()->create(['training_type' => TrainingTypes::MARKETING->value]);
        Training::factory()->create(['training_type' => TrainingTypes::FINANCIAL->value]);
        Training::factory()->create(['training_type' => TrainingTypes::FINANCIAL->value]);

        $dto = TrainingRepositoryDTO::fromArray([
            'training_type' => TrainingTypes::MARKETING->value,
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(1, $trainings->total());
        $this->assertCount(1, $trainings->items());
        $this->assertEquals(TrainingTypes::MARKETING->value, $trainings->first()->training_type->value);
    }

    #[Test]
    public function it_gets_trainings_by_multiple_training_type()
    {
        Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        Training::factory()->create(['training_type' => TrainingTypes::TECHNICAL->value]);
        Training::factory()->create(['training_type' => TrainingTypes::FINANCIAL->value]);

        $dto = TrainingRepositoryDTO::fromArray([
            'training_type' => [TrainingTypes::COMMERCIAL, TrainingTypes::TECHNICAL],
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(2, $trainings->total());
        $this->assertCount(2, $trainings->items());
        $this->assertEquals(TrainingTypes::COMMERCIAL->value, $trainings->first()->training_type->value);
        $this->assertEquals(TrainingTypes::TECHNICAL->value, $trainings->last()->training_type->value);
    }

    #[Test]
    public function it_gets_trainings_by_one_entity_id()
    {
        $entity = Entity::factory()->create();
        Training::factory()->create(['entity_id' => $entity->id]);
        Training::factory()->create();
        Training::factory()->create();

        $dto = TrainingRepositoryDTO::fromArray([
            'entity_id' => $entity->id,
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(1, $trainings->total());
        $this->assertCount(1, $trainings->items());
        $this->assertEquals($entity->name, $trainings->first()->entity->name);
    }

    #[Test]
    public function it_gets_trainings_by_multiple_entity_id()
    {
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        Training::factory()->create(['entity_id' => $entity1->id]);
        Training::factory()->create(['entity_id' => $entity2->id]);
        Training::factory()->create();

        $dto = TrainingRepositoryDTO::fromArray([
            'entity_id' => [$entity1->id, $entity2->id],
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(2, $trainings->total());
        $this->assertCount(2, $trainings->items());
        $this->assertEquals($entity1->name, $trainings->first()->entity->name);
        $this->assertEquals($entity2->name, $trainings->last()->entity->name);
    }

    #[Test]
    public function it_gets_trainings_by_created_at()
    {
        Training::factory()->create(['created_at' => '2026-01-01']);
        $training1 = Training::factory()->create(['created_at' => '2026-01-03']);
        $training2 = Training::factory()->create(['created_at' => '2026-01-05']);

        $dto = TrainingRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(2, $trainings->total());
        $this->assertCount(2, $trainings->items());
        $this->assertEquals($training1->name, $trainings->first()->name);
        $this->assertEquals($training2->name, $trainings->last()->name);
    }

    #[Test]
    public function it_gets_trainings_by_updated_at()
    {
        Training::factory()->create(['updated_at' => '2026-01-01']);
        $training1 = Training::factory()->create(['updated_at' => '2026-01-03']);
        $training2 = Training::factory()->create(['updated_at' => '2026-01-05']);

        $dto = TrainingRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(2, $trainings->total());
        $this->assertCount(2, $trainings->items());
        $this->assertEquals($training1->name, $trainings->first()->name);
        $this->assertEquals($training2->name, $trainings->last()->name);
    }

    #[Test]
    public function it_gets_all_trainings_when_no_filter_with_paginate_set()
    {
        Training::factory()->count(10)->create();

        $dto = TrainingRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $nodes = $this->repository->getTrainings($dto);

        $this->assertEquals(10, $nodes->total());
        $this->assertCount(5, $nodes->items());
    }

    #[Test]
    public function it_gets_all_trainings_when_no_filter_with_no_paginate_set()
    {
        Training::factory()->count(15)->create();

        $dto = TrainingRepositoryDTO::fromArray([]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(15, $trainings->total());
        $this->assertCount(10, $trainings->items());
    }

    #[Test]
    public function it_gets_all_trainings_when_perpage_is_all()
    {
        Training::factory()->count(12)->create();

        $dto = TrainingRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getTrainings($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_trainings_when_no_filter_with_order_column_and_order_direction_set()
    {
        $training1 = Training::factory()->create(['name' => 'TrainingC']);
        $training2 = Training::factory()->create(['name' => 'TrainingA']);
        $training3 = Training::factory()->create(['name' => 'TrainingB']);

        $dto = TrainingRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $trainings = $this->repository->getTrainings($dto);

        $this->assertEquals(3, $trainings->total());
        $this->assertCount(3, $trainings->items());
        $this->assertEquals($training1->name, $trainings[0]->name);
        $this->assertEquals($training3->name, $trainings[1]->name);
        $this->assertEquals($training2->name, $trainings[2]->name);
    }

    #[Test]
    public function it_gets_training_by_id()
    {
        $training = Training::factory()->create(['name' => 'Specific Training']);

        $foundTraining = $this->repository->getTrainingById($training->id);

        $this->assertNotNull($foundTraining);
        $this->assertEquals($training->name, $foundTraining->name);
        $this->assertEquals($training->id, $foundTraining->id);
    }

    #[Test]
    public function it_updates_training()
    {
        $entity = Entity::factory()->create();

        $training = Training::factory()->create([
            'name' => 'Old Name',
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::COMMERCIAL
        ]);

        $dto = TrainingRepositoryDTO::fromArray([
            'name' => 'New Name',
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::TECHNICAL->value
        ]);

        $updatedNode = $this->repository->update($dto, $training);

        $this->assertEquals($dto->name, $updatedNode->name);
        $this->assertEquals($dto->entity_id, $updatedNode->entity_id);
        $this->assertEquals($dto->training_type, $updatedNode->training_type->value);
        $this->assertDatabaseHas('trainings', [
            'id' => $training->id,
            'name' => 'New Name'
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $entity = Entity::factory()->create();

        $training = Training::factory()->create([
            'name' => 'Original Name',
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::COMMERCIAL->value
        ]);

        $dto = TrainingRepositoryDTO::fromArray([
            'name' => 'Updated Name',
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);

        $updatedTraining = $this->repository->update($dto, $training);

        $this->assertEquals($dto->name, $updatedTraining->name);
        $this->assertEquals($dto->training_type, $updatedTraining->training_type->value);
        $this->assertEquals($entity->id, $updatedTraining->entity_id);
    }

    #[Test]
    public function it_deletes_training()
    {
        $training = Training::factory()->create();

        $this->repository->delete($training);

        $this->assertSoftDeleted('trainings', ['id' => $training->id]);
    }

    #[Test]
    public function it_gets_user_trainings_completed_when_all_courses_are_completed()
    {
        $user = User::factory()->create();
        $training = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training->id]);
        $course2 = Course::factory()->create(['training_id' => $training->id]);

        $user->courses()->attach($course1->id, ['completed_at' => now()]);
        $user->courses()->attach($course2->id, ['completed_at' => now()]);

        $completed = $this->repository->getUserTrainingsCompleted($user);

        $this->assertCount(1, $completed);
        $this->assertEquals($training->id, $completed->first()->id);
    }

    #[Test]
    public function it_excludes_trainings_with_at_least_one_incomplete_course()
    {
        $user = User::factory()->create();
        $training = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training->id]);
        $course2 = Course::factory()->create(['training_id' => $training->id]);

        $user->courses()->attach($course1->id, ['completed_at' => now()]);
        $user->courses()->attach($course2->id, ['completed_at' => null]);

        $completed = $this->repository->getUserTrainingsCompleted($user);

        $this->assertCount(0, $completed);
    }

    #[Test]
    public function it_excludes_trainings_without_any_courses()
    {
        $user = User::factory()->create();
        Training::factory()->create();

        $completed = $this->repository->getUserTrainingsCompleted($user);

        $this->assertCount(0, $completed);
    }

    #[Test]
    public function it_counts_multiple_completed_trainings()
    {
        $user = User::factory()->create();
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);

        $user->courses()->attach($course1->id, ['completed_at' => now()]);
        $user->courses()->attach($course2->id, ['completed_at' => now()]);

        $completed = $this->repository->getUserTrainingsCompleted($user);

        $this->assertCount(2, $completed);
    }
}
