<?php

namespace Tests\Unit\Requests;

use App\Enums\TrainingTypes;
use App\Models\Entity;
use App\Models\Preference;
use App\Models\User;
use App\Services\Contracts\PreferenceServiceInterface;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferenceRequestBatchCreateTest extends TestCase
{
    #[Test]
    public function it_validates_successfully_with_training_types()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $preference = Preference::factory()->make([
            'user_id' => $targetUser->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference]));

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
    }

    #[Test]
    public function it_validates_successfully_with_entity_ids()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();

        $preference = Preference::factory()->create([
            'user_id' => $targetUser->id,
            'entity_id' => $entity1->id,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference]));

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
    }

    #[Test]
    public function it_validates_successfully_with_both_training_types_and_entity_ids()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $entity = Entity::factory()->create();

        $preference = Preference::factory()->make([
            'user_id' => $targetUser->id,
            'training_type' => TrainingTypes::MARKETING->value,
        ]);

        $preferenceService = Mockery::mock(PreferenceServiceInterface::class);
        $preferenceService->shouldReceive('createBatch')
            ->once()
            ->andReturn(collect([$preference]));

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
    }

    #[Test]
    public function it_fails_validation_when_user_id_is_missing()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingRequiredField('user_id'), $json['message']);
    }

    #[Test]
    public function it_fails_validation_when_user_id_does_not_exist()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => 99999,
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('user_id'), $json['message']);
    }

    #[Test]
    public function it_fails_validation_when_user_id_is_not_integer()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => 'invalid',
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_validation_when_neither_training_types_nor_entity_ids_provided()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_validation_with_invalid_training_type()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'training_types' => ['invalid_type'],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_validation_when_entity_id_does_not_exist()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'entity_ids' => [99999],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertStringContainsString('entity_ids.0', $json['message']);
    }

    #[Test]
    public function it_fails_validation_when_entity_id_is_not_integer()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'entity_ids' => ['invalid'],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_validation_when_training_types_is_not_array()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'training_types' => TrainingTypes::TECHNICAL->value,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_validation_when_entity_ids_is_not_array()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $entity = Entity::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/preferences/batch', [
            'user_id' => $targetUser->id,
            'entity_ids' => $entity->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_requires_authentication()
    {
        $response = $this->postJson('/api/preferences/batch', [
            'user_id' => 1,
            'training_types' => [TrainingTypes::TECHNICAL->value],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(401);
    }
}
