<?php

namespace Repository;

use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TrainingTypes;
use App\Models\Entity;
use App\Models\Preference;
use App\Models\User;
use App\Repositories\Implementation\PreferenceRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferenceRepositoryTest extends TestCase
{
    private PreferenceRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(PreferenceRepository::class);
    }

    // ─── getPreferencesByUser ──────────────────────────────────────────────────

    #[Test]
    public function it_returns_preferences_collection_for_user()
    {
        $user = User::factory()->create();
        $pref1 = Preference::factory()->create(['user_id' => $user->id]);
        $pref2 = Preference::factory()->create(['user_id' => $user->id]);
        Preference::factory()->create(); // pertence a outro usuário

        $result = $this->repository->getPreferencesByUser($user->id);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
        $this->assertCount(2, $result);
        $this->assertTrue($result->contains('id', $pref1->id));
        $this->assertTrue($result->contains('id', $pref2->id));
    }

    #[Test]
    public function it_returns_empty_collection_when_user_has_no_preferences_via_get_preferences_by_user()
    {
        $user = User::factory()->create();
        Preference::factory()->create(); // pertence a outro usuário

        $result = $this->repository->getPreferencesByUser($user->id);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
        $this->assertTrue($result->isEmpty());
    }

    // ─── create ───────────────────────────────────────────────────────────────

    #[Test]
    public function it_creates_preference()
    {
        $user = User::factory()->create();
        $entity = Entity::factory()->create();
        $dto = PreferenceRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'entity_id' => $entity->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
            'extras' => 'description',
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ]);

        $preference = $this->repository->create($dto);

        $this->assertInstanceOf(Preference::class, $preference);
        $this->assertEquals($dto->user_id, $preference->user_id);
        $this->assertEquals($dto->entity_id, $preference->entity->id);
        $this->assertDatabaseHas('preferences', ['training_type' => $dto->training_type]);
    }

    #[Test]
    public function it_gets_preferences_by_one_user_id()
    {
        $user = User::factory()->create();
        Preference::factory()->create(['user_id' => $user->id]);
        Preference::factory()->create();
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'user_id' => $user->id,
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(1, $preferences->total());
        $this->assertCount(1, $preferences->items());
        $this->assertEquals($user->id, $preferences->first()->user->id);
    }

    #[Test]
    public function it_gets_preferences_by_multiple_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        Preference::factory()->create(['user_id' => $user1->id]);
        Preference::factory()->create(['user_id' => $user2->id]);
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'user_id' => [$user1->id, $user2->id],
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(2, $preferences->total());
        $this->assertCount(2, $preferences->items());
        $this->assertEquals($user1->id, $preferences->first()->user->id);
        $this->assertEquals($user2->id, $preferences->last()->user->id);
    }


    #[Test]
    public function it_gets_preferences_by_one_entity_id()
    {
        $entity = Entity::factory()->create();
        Preference::factory()->create(['entity_id' => $entity->id]);
        Preference::factory()->create();
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'entity_id' => $entity->id,
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(1, $preferences->total());
        $this->assertCount(1, $preferences->items());
        $this->assertEquals($entity->id, $preferences->first()->entity->id);
    }

    #[Test]
    public function it_gets_preferences_by_multiple_entity_id()
    {
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        Preference::factory()->create(['entity_id' => $entity1->id]);
        Preference::factory()->create(['entity_id' => $entity2->id]);
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'entity_id' => [$entity1->id, $entity2->id],
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(2, $preferences->total());
        $this->assertCount(2, $preferences->items());
        $this->assertEquals($entity1->id, $preferences->first()->entity->id);
        $this->assertEquals($entity2->id, $preferences->last()->entity->id);
    }

    #[Test]
    public function it_gets_preferences_by_one_training_type()
    {
        Preference::factory()->create(['training_type' => TrainingTypes::TECHNICAL->value]);
        Preference::factory()->create();
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(1, $preferences->total());
        $this->assertCount(1, $preferences->items());
        $this->assertEquals(TrainingTypes::TECHNICAL->value, $preferences->first()->training_type);
    }

    #[Test]
    public function it_gets_preferences_by_multiple_training_type()
    {
        Preference::factory()->create(['training_type' => TrainingTypes::TECHNICAL->value]);
        Preference::factory()->create(['training_type' => TrainingTypes::FINANCIAL->value]);
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'training_type' => [TrainingTypes::TECHNICAL->value, TrainingTypes::FINANCIAL->value],
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(2, $preferences->total());
        $this->assertCount(2, $preferences->items());
        $this->assertEquals(TrainingTypes::TECHNICAL->value, $preferences->first()->training_type);
        $this->assertEquals(TrainingTypes::FINANCIAL->value, $preferences->last()->training_type);
    }

    #[Test]
    public function it_gets_preferences_by_extras()
    {
        Preference::factory()->create(['extras' => 'Esse é um teste de uma descrição']);
        Preference::factory()->create();
        Preference::factory()->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'extras' => 'um teste de uma',
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(1, $preferences->total());
        $this->assertCount(1, $preferences->items());
        $this->assertStringContainsString($dto->extras, $preferences->first()->extras);
    }

    #[Test]
    public function it_gets_preferences_by_created_by()
    {
        Preference::factory()->create(['created_at' => '2026-01-01']);
        $preference1 = Preference::factory()->create(['created_at' => '2026-01-03']);
        $preference2 = Preference::factory()->create(['created_at' => '2026-01-05']);

        $dto = PreferenceRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(2, $preferences->total());
        $this->assertCount(2, $preferences->items());
        $this->assertEquals($preference1->id, $preferences->first()->id);
        $this->assertEquals($preference2->id, $preferences->last()->id);

    }

    #[Test]
    public function it_gets_preferences_by_updated_at()
    {
        Preference::factory()->create(['updated_at' => '2026-01-01']);
        $preference1 = Preference::factory()->create(['updated_at' => '2026-01-03']);
        $preference2 = Preference::factory()->create(['updated_at' => '2026-01-05']);

        $dto = PreferenceRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(2, $preferences->total());
        $this->assertCount(2, $preferences->items());
        $this->assertEquals($preference1->id, $preferences->first()->id);
        $this->assertEquals($preference2->id, $preferences->last()->id);
    }

    #[Test]
    public function it_gets_all_preferences_when_no_filter_with_paginate_set()
    {
        Preference::factory()->count(10)->create();

        $dto = PreferenceRepositoryDTO::fromArray(['perPage' => 5]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(10, $preferences->total());
        $this->assertCount(5, $preferences->items());
    }

    #[Test]
    public function it_gets_all_preferences_when_no_filter_with_no_paginate_set()
    {
        Preference::factory()->count(15)->create();

        $dto = PreferenceRepositoryDTO::fromArray([]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(15, $preferences->total());
        $this->assertCount(10, $preferences->items());
    }

    #[Test]
    public function it_gets_all_preferences_when_perpage_is_all()
    {
        Preference::factory()->count(12)->create();

        $dto = PreferenceRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getPreferences($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_preferences_when_no_filter_with_order_column_and_order_direction_set()
    {
        $preference1 = Preference::factory()->create(['entity_id' => 100]);
        $preference2 = Preference::factory()->create(['entity_id' => 102]);
        $preference3 = Preference::factory()->create(['entity_id' => 101]);

        $dto = PreferenceRepositoryDTO::fromArray([
            'orderColumn' => 'entity_id',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $preferences = $this->repository->getPreferences($dto);

        $this->assertEquals(3, $preferences->total());
        $this->assertCount(3, $preferences->items());
        $this->assertEquals($preference2->entity_id, $preferences[0]->entity_id);
        $this->assertEquals($preference3->entity_id, $preferences[1]->entity_id);
        $this->assertEquals($preference1->entity_id, $preferences[2]->entity_id);
    }

    #[Test]
    public function it_gets_preference_by_id()
    {
        $preference = Preference::factory()->create();

        $foundPreference = $this->repository->getPreferenceById($preference->id);

        $this->assertNotNull($foundPreference);
        $this->assertEquals($preference->id, $foundPreference->id);
    }

    #[Test]
    public function it_updates_preference()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();
        $oldEntity = Entity::factory()->create();
        $newEntity = Entity::factory()->create();
        $oldPreference = Preference::factory()->create([
            'entity_id' => $oldEntity->id,
            'user_id' => $oldUser->id,
        ]);

        $dto = PreferenceRepositoryDTO::fromArray([
            'user_id' => $newUser->id,
            'entity_id' => $newEntity->id,
        ]);

        $updatedPreference = $this->repository->update($dto, $oldPreference);

        $this->assertInstanceOf(Preference::class, $updatedPreference);
        $this->assertEquals($dto->user_id, $updatedPreference->user->id);
        $this->assertEquals($dto->entity_id, $updatedPreference->entity->id);
        $this->assertDatabaseHas('preferences', ['user_id' => $dto->user_id]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();

        $preference = Preference::factory()->create([
            'entity_id' => Entity::factory()->create(),
            'user_id' => $oldUser,
        ]);

        $dto = PreferenceRepositoryDTO::fromArray([
            'user_id' => $newUser->id,
        ]);

        $updatedPreference = $this->repository->update($dto, $preference);

        $this->assertInstanceOf(Preference::class, $updatedPreference);
        $this->assertEquals($dto->user_id, $updatedPreference->user->id);
        $this->assertDatabaseHas('preferences', ['user_id' => $dto->user_id]);
    }

    #[Test]
    public function it_deletes_preference()
    {
        $preference = Preference::factory()->create();

        $this->repository->delete($preference);

        $this->assertSoftDeleted('preferences', ['id' => $preference->id]);
    }

    #[Test]
    public function it_returns_true_when_user_has_preferences()
    {
        $user = User::factory()->create();
        Preference::factory()->create(['user_id' => $user->id]);

        $dto = \App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO::fromInt($user->id);

        $result = $this->repository->userHasPreferences($dto);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_returns_false_when_user_has_no_preferences()
    {
        $user = User::factory()->create();

        $dto = \App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO::fromInt($user->id);

        $result = $this->repository->userHasPreferences($dto);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_creates_batch_of_preferences()
    {
        $user = User::factory()->create();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        $preferences = [
            [
                'user_id' => $user->id,
                'training_type' => TrainingTypes::TECHNICAL->value,
                'entity_id' => null,
            ],
            [
                'user_id' => $user->id,
                'training_type' => TrainingTypes::FINANCIAL->value,
                'entity_id' => null,
            ],
            [
                'user_id' => $user->id,
                'entity_id' => $entity1->id,
                'training_type' => null,
            ],
            [
                'user_id' => $user->id,
                'entity_id' => $entity2->id,
                'training_type' => null,
            ],
        ];

        $result = $this->repository->createBatch($preferences);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
        $this->assertCount(4, $result);

        foreach ($result as $preference) {
            $this->assertInstanceOf(Preference::class, $preference);
            $this->assertEquals($user->id, $preference->user_id);
        }

        $this->assertDatabaseHas('preferences', [
            'user_id' => $user->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);
        $this->assertDatabaseHas('preferences', [
            'user_id' => $user->id,
            'training_type' => TrainingTypes::FINANCIAL->value,
        ]);
        $this->assertDatabaseHas('preferences', [
            'user_id' => $user->id,
            'entity_id' => $entity1->id,
        ]);
        $this->assertDatabaseHas('preferences', [
            'user_id' => $user->id,
            'entity_id' => $entity2->id,
        ]);
    }

    #[Test]
    public function it_creates_empty_batch_when_array_is_empty()
    {
        $result = $this->repository->createBatch([]);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
        $this->assertCount(0, $result);
    }
}
