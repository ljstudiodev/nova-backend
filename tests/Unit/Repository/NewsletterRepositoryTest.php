<?php

namespace Repository;

use App\DTO\Repository\NewsletterRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Models\Newsletter;
use App\Models\User;
use App\Repositories\Implementation\NewsletterRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterRepositoryTest extends TestCase
{
    private NewsletterRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(NewsletterRepository::class);
    }

    #[Test]
    public function it_creates_newsletter()
    {
        $dto = NewsletterRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'title' => 'Acme Nova Backend News',
            'content' => 'Acme Corp News Content',
            'is_active' => true,
        ]);

        $newsletter = $this->repository->create($dto);

        $this->assertInstanceOf(Newsletter::class, $newsletter);
        $this->assertEquals($dto->user_id, $newsletter->user_id);
        $this->assertEquals($dto->title, $newsletter->title);
        $this->assertEquals($dto->content, $newsletter->content);
        $this->assertTrue($newsletter->is_active);
        $this->assertDatabaseHas('newsletters', ['title' => $dto->title, 'is_active' => true]);
    }

    #[Test]
    public function it_gets_newsletters_by_title()
    {
        Newsletter::factory()->create(['title' => 'Alpha Newsletter']);
        Newsletter::factory()->create(['title' => 'Beta Newsletter']);
        Newsletter::factory()->create(['title' => 'Gamma Newsletter']);

        $dto = NewsletterRepositoryDTO::fromArray([
            'title' => 'Alpha Newsletter',
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(1, $newsletters->total());
        $this->assertCount(1, $newsletters->items());
        $this->assertEquals('Alpha Newsletter', $newsletters->first()->title);
    }

    #[Test]
    public function it_gets_newsletters_by_content()
    {
        Newsletter::factory()->create(['content' => 'Alpha Newsletter']);
        Newsletter::factory()->create(['content' => 'Beta Newsletter']);
        Newsletter::factory()->create(['content' => 'Gamma Newsletter']);

        $dto = NewsletterRepositoryDTO::fromArray([
            'content' => 'Alpha Newsletter',
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(1, $newsletters->total());
        $this->assertCount(1, $newsletters->items());
        $this->assertEquals('Alpha Newsletter', $newsletters->first()->content);
    }

    #[Test]
    public function it_gets_newsletters_by_one_user_id()
    {
        $user = User::factory()->create();
        $newsletterFiltered = Newsletter::factory()->create(['user_id' => $user->id]);
        Newsletter::factory()->create();
        Newsletter::factory()->create();

        $dto = NewsletterRepositoryDTO::fromArray([
            'role' => RoleNames::ADMIN->value,
            'user_id' => $user->id,
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(1, $newsletters->total());
        $this->assertCount(1, $newsletters->items());
        $this->assertEquals($newsletterFiltered->user_id, $newsletters->first()->user_id);
    }

    #[Test]
    public function it_gets_newsletters_by_multiple_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $newsletter1 = Newsletter::factory()->create(['user_id' => $user1->id]);
        $newsletter2 = Newsletter::factory()->create(['user_id' => $user2->id]);
        Newsletter::factory()->create();

        $dto = NewsletterRepositoryDTO::fromArray([
            'role' => RoleNames::ADMIN->value,
            'user_id' => [$user1->id, $user2->id],
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(2, $newsletters->total());
        $this->assertCount(2, $newsletters->items());
        $this->assertEquals($newsletter1->title, $newsletters->first()->title);
        $this->assertEquals($newsletter2->title, $newsletters->last()->title);
    }

    #[Test]
    public function it_gets_newsletters_by_created_at()
    {
        Newsletter::factory()->create(['created_at' => '2026-01-01']);
        $newsletter1 = Newsletter::factory()->create(['created_at' => '2026-01-03']);
        $newsletter2 = Newsletter::factory()->create(['created_at' => '2026-01-05']);

        $dto = NewsletterRepositoryDTO::fromArray([
            'created_at' => ['2026-01-03', '2026-01-06'],
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(2, $newsletters->total());
        $this->assertCount(2, $newsletters->items());
        $this->assertEquals($newsletter1->title, $newsletters->first()->title);
        $this->assertEquals($newsletter2->title, $newsletters->last()->title);
    }

    #[Test]
    public function it_gets_newsletters_by_updated_at()
    {
        Newsletter::factory()->create(['updated_at' => '2026-01-01']);
        $newsletter1 = Newsletter::factory()->create(['updated_at' => '2026-01-03']);
        $newsletter2 = Newsletter::factory()->create(['updated_at' => '2026-01-05']);

        $dto = NewsletterRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-03', '2026-01-06'],
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(2, $newsletters->total());
        $this->assertCount(2, $newsletters->items());
        $this->assertEquals($newsletter1->title, $newsletters->first()->title);
        $this->assertEquals($newsletter2->title, $newsletters->last()->title);
    }

    #[Test]
    public function it_gets_all_newsletters_when_no_filter_with_paginate_set()
    {
        Newsletter::factory()->count(10)->create();

        $dto = NewsletterRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(10, $newsletters->total());
        $this->assertCount(5, $newsletters->items());
    }

    #[Test]
    public function it_gets_all_newsletters_when_no_filter_with_no_paginate_set()
    {
        Newsletter::factory()->count(15)->create();

        $dto = NewsletterRepositoryDTO::fromArray([]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(15, $newsletters->total());
        $this->assertCount(10, $newsletters->items());
    }

    #[Test]
    public function it_gets_all_newsletters_when_perpage_is_all()
    {
        Newsletter::factory()->count(12)->create();

        $dto = NewsletterRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getNewsletters($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_newsletters_when_no_filter_with_order_column_and_order_direction_set()
    {
        $newsletter1 = Newsletter::factory()->create(['title' => 'NewsletterC']);
        $newsletter2 = Newsletter::factory()->create(['title' => 'NewsletterA']);
        $newsletter3 = Newsletter::factory()->create(['title' => 'NewsletterB']);

        $dto = NewsletterRepositoryDTO::fromArray([
            'orderColumn' => 'title',
            'orderDirection' => OrderDirection::DESC
        ]);

        $newsletters = $this->repository->getNewsletters($dto);

        $this->assertEquals(3, $newsletters->total());
        $this->assertCount(3, $newsletters->items());
        $this->assertEquals($newsletter1->title, $newsletters[0]->title);
        $this->assertEquals($newsletter3->title, $newsletters[1]->title);
        $this->assertEquals($newsletter2->title, $newsletters[2]->title);
    }

    #[Test]
    public function it_gets_newsletter_by_id()
    {
        $newsletter = Newsletter::factory()->create(['title' => 'Specific Newsletter']);

        $foundNewsletter = $this->repository->getNewsletterById($newsletter->id);

        $this->assertNotNull($foundNewsletter);
        $this->assertEquals('Specific Newsletter', $foundNewsletter->title);
        $this->assertEquals($newsletter->id, $foundNewsletter->id);
    }

    #[Test]
    public function it_updates_newsletter()
    {
        $newsletter = Newsletter::factory()->create();

        $dto = NewsletterRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'title' => 'Acme Nova Backend News',
            'content' => 'Acme Corp News Content',
        ]);

        $updatedCourse = $this->repository->update($dto, $newsletter);

        $this->assertInstanceOf(Newsletter::class, $updatedCourse);
        $this->assertEquals($dto->user_id, $updatedCourse->user_id);
        $this->assertEquals($dto->title, $updatedCourse->title);
        $this->assertEquals($dto->content, $updatedCourse->content);
        $this->assertDatabaseHas('newsletters', ['title' => $dto->title]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();

        $newsletter = Newsletter::factory()->create([
            'title' => 'Original Name',
            'user_id' => $oldUser->id
        ]);

        $dto = NewsletterRepositoryDTO::fromArray([
            'title' => 'Updated Name',
            'user_id' => $newUser->id,
        ]);

        $updatedNewsletter = $this->repository->update($dto, $newsletter);

        $this->assertEquals($dto->title, $updatedNewsletter->title);
        $this->assertEquals($dto->user_id, $updatedNewsletter->user_id);
    }

    #[Test]
    public function it_deletes_course()
    {
        $newsletter = Newsletter::factory()->create();
        $newsletterId = $newsletter->id;

        $this->repository->delete($newsletter);

        $this->assertSoftDeleted('Newsletters', ['id' => $newsletterId]);
    }

}
