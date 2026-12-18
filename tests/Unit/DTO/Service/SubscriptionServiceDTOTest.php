<?php

namespace DTO\Service;

use App\DTO\Service\SubscriptionServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\SubscriptionReasons;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionServiceDTOTest extends TestCase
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
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = SubscriptionServiceDTO::fromArray($data);

        $this->assertEquals($data['subscriber_id'], $dto->subscriber_id);
        $this->assertEquals($data['publisher_id'], $dto->publisher_id);
        $this->assertEquals($data['reason'], $dto->reason);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection->value);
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
            'perPage' => 10,
            'orderColumn' => 'reason',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = SubscriptionServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->subscriber_id, $array['subscriber_id']);
        $this->assertEquals($dto->publisher_id, $array['publisher_id']);
        $this->assertEquals($dto->reason, $array['reason']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection->value, $array['orderDirection']->value);
        $this->assertEquals($dto->created_at, $array['created_at']);
        $this->assertEquals($dto->updated_at, $array['updated_at']);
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
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = SubscriptionServiceDTO::fromArray($data);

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
        $dto = SubscriptionServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
