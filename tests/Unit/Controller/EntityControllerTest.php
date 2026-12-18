<?php

namespace Controller;

use App\Enums\Storages;
use App\Models\Entity;
use App\Services\Contracts\EntityServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class EntityControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_entity_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($entity->take(10), 10,10,1);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/entities/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'logo_path',
                    'dominant_color',
                    'secondary_color'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $entity) {
            $this->assertIsInt($entity['id']);
            $this->assertIsString($entity['name']);
            $this->assertIsString($entity['logo_path']);
            $this->assertStringStartsWith('https://testaccount.blob.core.windows.net/test-container-public/', $entity['logo_path']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->count(10)->create();

        $paginated = new LengthAwarePaginator($entity->take(8), 10,8,1);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/entities/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_entities()
    {
        $user = $this->authenticatedUser();
        $entityFiltered = Entity::factory()->create(['name' => 'Alpha Entity']);
        Entity::factory()->create(['name' => 'Beta Entity']);

        $paginated = new LengthAwarePaginator([$entityFiltered], 10,8,1);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/entities/list?name=Alpha&perPage=10', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($entityFiltered->name, $json[0]['name']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_entity()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('show')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson("/api/entities/{$entity->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['logo_path']);
        $this->assertStringStartsWith('https://testaccount.blob.core.windows.net/test-container-public/', $json['logo_path']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_entity()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/entities/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_entity_and_returns_correct_structure()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('create')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/entities/create', [
            'name' => 'New Entity',
            'logo' => UploadedFile::fake()->image('logo.jpg'),
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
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
                'logo_path',
                'dominant_color',
                'secondary_color'
            ]
        ]);
        $response->assertJsonFragment(['name' => $entity->name]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['logo_path']);
        $this->assertStringStartsWith('https://testaccount.blob.core.windows.net/test-container-public/', $json['logo_path']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('create');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/entities/create', [
            'name' => '123'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_color_format_create()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('create');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/entities/create', [
            'name' => 'Test Entity',
            'logo' => UploadedFile::fake()->image('logo.jpg'),
            'dominant_color' => 'invalid-color',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_secondary_color_format_create()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('create');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/entities/create', [
            'name' => 'Test Entity',
            'logo' => UploadedFile::fake()->image('logo.jpg'),
            'dominant_color' => '#FF5733',
            'secondary_color' => 'invalid-color',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_name_entity_name_already_exists_create()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();
        Entity::factory()->create(['name' => 'Alpha Entity']);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('create');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/entities/create', [
            'name' => 'Alpha Entity',
            'logo' => UploadedFile::fake()->image('logo.jpg'),
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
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
    public function it_updates_entity_and_returns_correct_structure()
    {
        Storage::fake(Storages::PUBLIC->value);
        Storage::disk('public')->put('logos/fake.pdf', 'fake content');
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create([
            'name' => 'Old Name',
            'logo' => 'fake.pdf'
        ]);
        $entity->name = 'Updated Name';
        $entity->logo = 'new-logo.pdf';

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [
            'name' => 'Updated Name',
            'logo' => 'path/to/azure/blob',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => 'Updated Name']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Updated Name', $json['name']);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates_logo()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create([
            'name' => 'Entity Name'
        ]);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [
            'name' => 'Entity Name',
            'logo' => 'path/to/azure/blob',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => 'Entity Name']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Entity Name', $json['name']);
    }

    #[Test]
    public function it_does_not_require_name_on_update()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create(['name' => 'Entity Name']);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [
            'dominant_color' => '#FF5733',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $this->assertEquals('Entity Name', $response->json()['data']['name']);
    }

    #[Test]
    public function it_does_not_require_colors_on_update()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $entity->name = 'Updated Name';

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [
            'name' => 'Updated Name',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $this->assertEquals('Updated Name', $response->json()['data']['name']);
    }

    #[Test]
    public function it_accepts_null_for_optional_fields_on_update()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        // so "logo" e nullable; name e as cores sao NOT NULL e nao aceitam null
        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [
            'logo' => null,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_returns_400_when_update_body_is_empty()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('update');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(400);
    }

    #[Test]
    #[DataProvider('invalidColorFields')]
    public function it_validates_color_format_when_provided_on_update(string $field, string $value)
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('update');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson("/api/entities/{$entity->id}", [
            $field => $value,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertStringContainsString(str_replace('_', ' ', $field), $json['message']);
    }

    public static function invalidColorFields(): array
    {
        return [
            'dominant color without hash' => ['dominant_color', 'FF5733'],
            'dominant color named' => ['dominant_color', 'red'],
            'dominant color short hex' => ['dominant_color', '#FFF'],
            'secondary color without hash' => ['secondary_color', '3498DB'],
            'secondary color invalid chars' => ['secondary_color', '#GGGGGG'],
        ];
    }

    #[Test]
    public function it_returns_404_when_update_id_is_not_numeric()
    {
        $user = $this->authenticatedUser();

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('update');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/entities/update', [
            'name' => 'Updated Name',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_validates_name_entity_name_already_exists_update()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create(['name' => 'Alpha Entity']);
        Entity::factory()->create(['name' => 'Beta Entity']);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldNotReceive('update');

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson("/api/entities/$entity->id", [
            'name' => 'Beta Entity',
            'logo' => 'path/to/azure/blob',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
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
    public function it_deletes_entity_and_returns_204()
    {
        Storage::fake(Storages::PUBLIC->value);
        Storage::disk('public')->put('logos/fake.pdf', 'fake content');

        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create([
            'logo' => 'fake.pdf'
        ]);

        $entityService = Mockery::mock(EntityServiceInterface::class);
        $entityService->shouldReceive('delete')->once();

        $this->app->instance(EntityServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->deleteJson("/api/entities/{$entity->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/entities/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/entities/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/entities/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/entities/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
