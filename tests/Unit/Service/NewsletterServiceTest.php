<?php

namespace Service;

use App\DTO\Service\NewsletterServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Models\Newsletter;
use App\Models\User;
use App\Repositories\Contracts\NewsletterRepositoryInterface;
use App\Services\Implementation\NewsletterService;
use App\Validators\NewsletterValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Queue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_newsletter_list_and_default_paginate_qtd()
    {
        $userMock = User::factory()->create();
        $newsletter = Newsletter::factory()->count(15)->create([
            'user_id' => $userMock->id,
        ]);

        $paginated = new LengthAwarePaginator($newsletter->take(10), 10,10,1);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletters')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());

        $dto = NewsletterServiceDTO::fromArray(['subscriber_id' => $userMock->id]);
        $result = $service->list($dto);


        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $k => $item) {
            $this->assertEquals($newsletter[$k]->id, $item['id']);
            $this->assertEquals($newsletter[$k]->user->id, $item['user']['id']);
            $this->assertEquals($newsletter[$k]->title, $item['title']);
            $this->assertEquals($newsletter[$k]->content, $item['content']);
            $this->assertEquals($newsletter[$k]->media_path, $item['media_path']);
            $this->assertEquals($newsletter[$k]->created_at, $item['created_at']);
            $this->assertEquals($newsletter[$k]->updated_at, $item['created_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $newsletter = Newsletter::factory()->count(10)->create();

        $paginated = new LengthAwarePaginator($newsletter->take(8), 10,8,1);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletters')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'subscriber_id' => User::factory()->create()->id,
            'perPage' => 8
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_newsletters_by_one_user_id()
    {
        $mockUser = User::factory()->create();
        $newsletterFiltered = Newsletter::factory()->create(['user_id' => $mockUser->id]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletterFiltered], 10,8,1);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletters')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'subscriber_id' => $mockUser->id,
            'user_id' => $mockUser->id,
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($newsletterFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_newsletters_by_multiple_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $newsletter1 = Newsletter::factory()->create(['user_id' => $user1->id]);
        $newsletter2 = Newsletter::factory()->create(['user_id' => $user2->id]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletter1, $newsletter2], 10,8,1);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletters')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'subscriber_id' => $user1->id,
            'user_id' => [$user1->id, $user2->id],
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($newsletter1->user->id, $json[0]['user']['id']);
        $this->assertEquals($newsletter2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_newsletters_by_user_id()
    {
        $userMock = User::factory()->create();

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldNotReceive('list');

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'subscriber_id' => $userMock->id,
            'user_id' => [$userMock->name],
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_newsletters_by_title()
    {
        $title = 'Alpha Newsletter';
        $newsletterFiltered = Newsletter::factory()->create(['title' => $title]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletterFiltered], 10,8,1);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletters')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'subscriber_id' => User::factory()->create()->id,
            'title' => $title
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($newsletterFiltered->title, $json[0]['title']);
    }

    #[Test]
    public function it_filters_newsletters_by_content()
    {
        $content = 'This is the content of newsletter';
        $newsletterFiltered = Newsletter::factory()->create(['content' => $content]);
        Newsletter::factory()->create();

        $paginated = new LengthAwarePaginator([$newsletterFiltered], 10,8,1);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletters')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'subscriber_id' => User::factory()->create()->id,
            'content' => $content,
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($newsletterFiltered->content, $json[0]['content']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_newsletter_find_by_id()
    {
        $newsletter = Newsletter::factory()->create();

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletterById')
            ->once()
            ->andReturn($newsletter);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $result = $service->show($newsletter->id);

        $this->assertEquals($newsletter->id, $result->id);
        $this->assertEquals($newsletter->user->id, $result->user->id);
        $this->assertEquals($newsletter->title, $result->title);
        $this->assertEquals($newsletter->content, $result->content);
        $this->assertEquals($newsletter->media_path, $result->media_path);
        $this->assertEquals($newsletter->created_at, $result->created_at);
        $this->assertEquals($newsletter->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_returns_404_for_non_existent_newsletter_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletterById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_newsletter_and_returns_correct_structure()
    {
        $userMock = User::factory()->create();
        $newsletter = Newsletter::factory()->create(['user_id' => $userMock->id]);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('create')
            ->once()
            ->andReturn($newsletter);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'user_id' => $userMock->id,
            'title' => 'First Newsletter',
            'content' => 'Newsletter content',
            'is_active' => true,
        ]);
        $result = $service->create($dto);

        $this->assertEquals($newsletter->id, $result->id);
        $this->assertEquals($newsletter->user->id, $result->user->id);
        $this->assertEquals($newsletter->title, $result->title);
        $this->assertEquals($newsletter->content, $result->content);
        $this->assertEquals($newsletter->media_path, $result->media_path);
        $this->assertEquals($newsletter->created_at, $result->created_at);
        $this->assertEquals($newsletter->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_validates_user_not_exists_create()
    {
        User::factory()->create();

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldNotReceive('create');

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'user_id' => 99,
            'title' => 'First Newsletter',
            'content' => 'Newsletter content',
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('user_id'));
        $service->create($dto);
    }

    #[Test]
    public function it_updates_newsletter_and_returns_correct_structure()
    {
        $newsletter = Newsletter::factory()->create();
        $newsletter->title = 'Newsletter Update';
        $newsletter->content = 'an updated content';

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldNotReceive('getNewsletterById')
            ->once()
            ->andReturn($newsletter);
        $newsletterRepository->shouldReceive('update')
            ->once()
            ->andReturn($newsletter);

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'title' => 'Newsletter Update',
            'content' => 'an updated content',
            'is_active' => true,
        ]);
        $result = $service->update($dto, $newsletter->id);

        $this->assertEquals($newsletter->id, $result->id);
        $this->assertEquals($dto->title, $result->title);
        $this->assertEquals($dto->content, $result->content);
    }

    #[Test]
    public function it_validates_newsletter_not_exists_update()
    {
        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletterById')
            ->once()
            ->with(99)
            ->andThrow(new ModelNotFoundException());
        $newsletterRepository->shouldNotReceive('update');

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'title' => 'Newsletter Update',
            'content' => 'an updated content',
        ]);

        $this->expectException(ModelNotFoundException::class);
        $service->update($dto, 99);
    }

    #[Test]
    public function it_prohibits_user_id_on_update()
    {
        $newsletter = Newsletter::factory()->create();

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldNotReceive('update');

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $dto = NewsletterServiceDTO::fromArray([
            'user_id' => 99,
            'title' => 'Newsletter Update',
            'content' => 'an updated content',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->missingFieldMessage('user_id'));
        $service->update($dto, $newsletter->id);
    }

    #[Test]
    public function it_deletes_newsletter_and_returns_204()
    {
        Queue::fake();

        $newsletter = Newsletter::factory()->create();

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletterById')
            ->once()
            ->andReturn($newsletter);
        $newsletterRepository->shouldReceive('delete')->once();

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $service->delete($newsletter->id);
    }

    #[Test]
    public function it_dispatches_azure_blob_delete_job_for_media_path_on_delete()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $newsletter = Newsletter::factory()->create([
            'media_path' => '/blobServices/default/containers/container/blobs/newsletters/1/media_2026-01-01.png',
        ]);

        $newsletterRepository = Mockery::mock(NewsletterRepositoryInterface::class);
        $newsletterRepository->shouldReceive('getNewsletterById')
            ->once()
            ->andReturn($newsletter);
        $newsletterRepository->shouldReceive('delete')->once();

        $this->app->instance(NewsletterRepositoryInterface::class, $newsletterRepository);

        $service = new NewsletterService($newsletterRepository, new NewsletterValidator());
        $service->delete($newsletter->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }
}
