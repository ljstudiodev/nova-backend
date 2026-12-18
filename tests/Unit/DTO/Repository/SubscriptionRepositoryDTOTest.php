<?php

namespace DTO\Repository;

use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\SubscriptionReasons;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'subscriber_id' => 2,
            'publisher_id' => 1,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
            'perPage' => 10,
            'orderColumn' => 'reason',
            'orderDirection' => OrderDirection::ASC,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = SubscriptionRepositoryDTO::fromArray($data);

        $this->assertEquals($data['subscriber_id'], $dto->subscriber_id);
        $this->assertEquals($data['publisher_id'], $dto->publisher_id);
        $this->assertEquals($data['reason'], $dto->reason);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
        $this->assertEquals($data['created_at'], $dto->created_at);
        $this->assertEquals($data['updated_at'], $dto->updated_at);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'subscriber_id' => 2,
            'publisher_id' => 1,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
        ];
        $dto = SubscriptionRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->subscriber_id, $array['subscriber_id']);
        $this->assertEquals($dto->publisher_id, $array['publisher_id']);
        $this->assertEquals($dto->reason, $array['reason']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'subscriber_id' => 2,
            'publisher_id' => 1,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
            'perPage' => 10,
            'orderColumn' => 'reason',
            'orderDirection' => OrderDirection::ASC,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = SubscriptionRepositoryDTO::fromArray($data);

        $this->assertIsInt($dto->subscriber_id);
        $this->assertIsInt($dto->publisher_id);
        $this->assertIsString($dto->reason);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
        $this->assertIsArray($dto->created_at);
        $this->assertIsArray($dto->updated_at);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = SubscriptionRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
