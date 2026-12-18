<?php

namespace Controller;

use App\Enums\Storages;
use App\Models\Newsletter;
use App\Models\User;
use App\Services\Contracts\NewsletterServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class NewsletterControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_newsletter_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();

        $userMock = User::factory()->create();
        $newsletter = Newsletter::factory()->count(15)->create([
            'user_id' => $userMock->id,
        ]);

        $paginated = new LengthAwarePaginator($newsletter->take(10), 10,10,1);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/newsletters/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'user',
                    'title',
                    'content',
                    'media_path',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $newsletter) {
            $this->assertIsInt($newsletter['id']);
            $this->assertIsArray($newsletter['user']);
            $this->assertIsString($newsletter['title']);
            $this->assertIsString($newsletter['content']);
            $this->assertIsString($newsletter['media_path']);
            $this->assertIsString($newsletter['created_at']);
            $this->assertIsString($newsletter['created_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $newsletter = Newsletter::factory()->count(10)->create();

        $paginated = new LengthAwarePaginator($newsletter->take(8), 10,8,1);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson('/api/newsletters/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_newsletters_by_one_user_id()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $newsletterFiltered = Newsletter::factory()->create(['user_id' => $mockUser->id]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletterFiltered], 10,8,1);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson("/api/newsletters/list?user_id=$mockUser->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($newsletterFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_newsletters_by_multiple_user_id()
    {
        $user = $this->authenticatedUser();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $newsletter1 = Newsletter::factory()->create(['user_id' => $user1->id]);
        $newsletter2 = Newsletter::factory()->create(['user_id' => $user2->id]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletter1, $newsletter2], 10,8,1);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson("/api/newsletters/list?user_id[]=$user1->id&user_id[]=$user2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($newsletter1->user->id, $json[0]['user']['id']);
        $this->assertEquals($newsletter2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_newsletters_by_user_id()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldNotReceive('list');

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson("/api/newsletters/list?user_id=$userMock->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The user id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_newsletters_by_title()
    {
        $user = $this->authenticatedUser();
        $title = 'Alpha Newsletter';
        $newsletterFiltered = Newsletter::factory()->create(['title' => $title]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletterFiltered], 10,8,1);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson("/api/newsletters/list?title=$title&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($newsletterFiltered->title, $json[0]['title']);
    }

    #[Test]
    public function it_filters_newsletters_by_content()
    {
        $user = $this->authenticatedUser();
        $content = 'This is the content of newsletter';
        $newsletterFiltered = Newsletter::factory()->create(['content' => $content]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletterFiltered], 10,8,1);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson("/api/newsletters/list?content=is the content&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($newsletterFiltered->content, $json[0]['content']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_newsletter_find_by_id()
    {
        $user = $this->authenticatedUser();
        $newsletter = Newsletter::factory()->create();

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('show')
            ->once()
            ->andReturn($newsletter);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->getJson("/api/newsletters/{$newsletter->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'title',
                'content',
                'media_path',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsString($json['title']);
        $this->assertIsString($json['content']);
        $this->assertIsString($json['media_path']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_newsletter_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/newsletters/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_newsletter_and_returns_correct_structure()
    {
        Storage::fake(Storages::PUBLIC->value);
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();
        $newsletter = Newsletter::factory()->create(['user_id' => $userMock->id]);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('create')
            ->once()
            ->andReturn($newsletter);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->postJson('/api/newsletters/create', [
            'user_id' => $userMock->id,
            'title' => 'First Newsletter',
            'content' => 'Newsletter content',
            'is_active' => true,
            'media_path' => UploadedFile::fake()->image('image.jpg')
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
                'title',
                'content',
                'media_path',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsString($json['title']);
        $this->assertIsString($json['content']);
        $this->assertIsString($json['media_path']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_forces_authenticated_user_as_author_on_create()
    {
        $user = $this->authenticatedUser();
        $otherUser = User::factory()->create();
        $newsletter = Newsletter::factory()->create(['user_id' => $user->id]);

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->user_id === $user->id)
            ->andReturn($newsletter);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->postJson('/api/newsletters/create', [
            'user_id' => $otherUser->id,
            'title' => 'First Newsletter',
            'content' => 'Newsletter content',
            'is_active' => true,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_is_active_required_on_create()
    {
        $user = $this->authenticatedUser();

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldNotReceive('create');

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->postJson('/api/newsletters/create', [
            'title' => 'First Newsletter',
            'content' => 'Newsletter content',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingRequiredField('is_active'), $json['message']);
    }

    #[Test]
    public function it_updates_newsletter_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $newsletter = Newsletter::factory()->create();
        $newsletter->title = 'Newsletter Update';
        $newsletter->content = 'an updated content';

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('update')
            ->once()
            ->andReturn($newsletter);

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/newsletters/{$newsletter->id}", [
            'title' => 'Newsletter Update',
            'content' => 'an updated content',
            'media_path' => 'path/to/azure/blob'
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
                'title',
                'content',
                'media_path',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Newsletter Update', $json['title']);
        $this->assertEquals('an updated content', $json['content']);
    }

    #[Test]
    public function it_prohibits_user_id_on_update()
    {
        $user = $this->authenticatedUser();
        $newsletter = Newsletter::factory()->create();
        $newsletter->title = 'Newsletter Update';
        $newsletter->content = 'an updated content';

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldNotReceive('update');

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->patchJson("/api/newsletters/{$newsletter->id}", [
            'user_id' => 99,
            'title' => 'Newsletter Update',
            'content' => 'an updated content',
            'media_path' => 'path/to/azure/blob'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('user_id'), $json['message']);
    }

    #[Test]
    public function it_deletes_newsletter_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $newsletter = Newsletter::factory()->create();

        $newsletterService = Mockery::mock(NewsletterServiceInterface::class);
        $newsletterService->shouldReceive('delete')->once();

        $this->app->instance(NewsletterServiceInterface::class, $newsletterService);

        $response = $this->actingAs($user)->deleteJson("/api/newsletters/{$newsletter->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/newsletters/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/newsletters/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/newsletters/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/newsletters/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
