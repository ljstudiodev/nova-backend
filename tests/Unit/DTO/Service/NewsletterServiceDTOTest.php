<?php

namespace DTO\Service;

use App\DTO\Service\NewsletterServiceDTO;
use App\Enums\OrderDirection;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'title' => 'New Newsletter',
            'content' => 'Content Fake Newsletter',
            'perPage' => 10,
            'orderColumn' => 'title',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = NewsletterServiceDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['title'], $dto->title);
        $this->assertEquals($data['content'], $dto->content);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection->value);
        $this->assertIsArray($dto->created_at);
        $this->assertIsArray($dto->updated_at);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'title' => 'New Newsletter',
            'content' => 'Content Fake Newsletter',
            'perPage' => 10,
            'orderColumn' => 'title',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = NewsletterServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->user_id, $array['user_id']);
        $this->assertEquals($dto->title, $array['title']);
        $this->assertEquals($dto->content, $array['content']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
        $this->assertIsArray($array['created_at']);
        $this->assertIsArray($array['updated_at']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'title' => 'New Newsletter',
            'content' => 'Content Fake Newsletter',
            'perPage' => 10,
            'orderColumn' => 'title',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = NewsletterServiceDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsString($dto->title);
        $this->assertIsString($dto->content);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
        $this->assertIsArray($dto->created_at);
        $this->assertIsArray($dto->updated_at);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = NewsletterServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
