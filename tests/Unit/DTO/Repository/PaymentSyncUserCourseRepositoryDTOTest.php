<?php

namespace Tests\Unit\DTO\Repository;

use App\DTO\Repository\Payment\PaymentSyncUserCourseRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentSyncUserCourseRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $dto = PaymentSyncUserCourseRepositoryDTO::fromArray([
            'payment_id' => 100,
            'user_id' => 5,
            'course_id' => 10,
        ]);

        $this->assertEquals(100, $dto->payment_id);
        $this->assertEquals(5, $dto->user_id);
        $this->assertEquals(10, $dto->course_id);
    }

    #[Test]
    public function it_converts_dto_to_array_with_snake_case_keys()
    {
        $dto = PaymentSyncUserCourseRepositoryDTO::fromArray([
            'payment_id' => 1,
            'user_id' => 2,
            'course_id' => 3,
        ]);
        $array = $dto->toArray();

        $this->assertCount(3, $array);
        $this->assertArrayHasKey('payment_id', $array);
        $this->assertArrayHasKey('user_id', $array);
        $this->assertArrayHasKey('course_id', $array);
        $this->assertEquals(1, $array['payment_id']);
        $this->assertEquals(2, $array['user_id']);
        $this->assertEquals(3, $array['course_id']);
    }

    #[Test]
    public function it_enforces_int_types_on_properties()
    {
        $dto = PaymentSyncUserCourseRepositoryDTO::fromArray([
            'payment_id' => 1,
            'user_id' => 2,
            'course_id' => 3,
        ]);

        $this->assertIsInt($dto->payment_id);
        $this->assertIsInt($dto->user_id);
        $this->assertIsInt($dto->course_id);
    }
}
