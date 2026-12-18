<?php

namespace DTO\Service;

use App\DTO\Service\ActivityServiceDTO;
use App\Enums\ActivityTypes;
use App\Enums\OrderDirection;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Models\UserProgress;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
            'browser' => 'Chrome',
            'os' => 'Windows',
            'is_robot' => false,
            'is_mobile' => false,
            'is_desktop' => true,
            'is_tablet' => false,
            'robot' => null,
            'device' => 'Desktop',
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = ActivityServiceDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['activity_type'], $dto->activity_type);
        $this->assertEquals($data['exam_attempt_id'], $dto->exam_attempt_id);
        $this->assertEquals($data['user_progress_id'], $dto->user_progress_id);
        $this->assertEquals($data['ip_address'], $dto->ip_address);
        $this->assertEquals($data['browser'], $dto->browser);
        $this->assertEquals($data['os'], $dto->os);
        $this->assertEquals($data['is_robot'], $dto->is_robot);
        $this->assertEquals($data['is_mobile'], $dto->is_mobile);
        $this->assertEquals($data['is_desktop'], $dto->is_desktop);
        $this->assertEquals($data['is_tablet'], $dto->is_tablet);
        $this->assertNull($dto->robot);
        $this->assertEquals($data['device'], $dto->device);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
            'browser' => 'Firefox',
            'os' => 'Linux',
            'is_robot' => false,
            'is_mobile' => false,
            'is_desktop' => true,
            'is_tablet' => false,
            'robot' => null,
            'device' => 'PC',
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = ActivityServiceDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->user_id, $array['user_id']);
        $this->assertEquals($dto->activity_type, $array['activity_type']);
        $this->assertEquals($dto->exam_attempt_id, $array['exam_attempt_id']);
        $this->assertEquals($dto->user_progress_id, $array['user_progress_id']);
        $this->assertEquals($dto->ip_address, $array['ip_address']);
        $this->assertEquals($dto->browser, $array['browser']);
        $this->assertEquals($dto->os, $array['os']);
        $this->assertEquals($dto->device, $array['device']);
        $this->assertEquals($dto->robot, $array['robot']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($array['created_at'][0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($array['created_at'][1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($array['updated_at'][0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($array['updated_at'][1])->endOfDay());
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
            'browser' => 'Safari',
            'os' => 'macOS',
            'is_robot' => false,
            'is_mobile' => false,
            'is_desktop' => true,
            'is_tablet' => false,
            'robot' => null,
            'device' => 'MacBook',
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = ActivityServiceDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsString($dto->activity_type);
        $this->assertIsInt($dto->exam_attempt_id);
        $this->assertIsInt($dto->user_progress_id);
        $this->assertIsString($dto->ip_address);
        $this->assertIsString($dto->browser);
        $this->assertIsString($dto->os);
        $this->assertIsString($dto->device);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_with_nullable_fields_as_null()
    {
        $dto = ActivityServiceDTO::fromArray([]);

        $this->assertNull($dto->user_id);
        $this->assertNull($dto->activity_type);
        $this->assertNull($dto->browser);
        $this->assertNull($dto->os);
        $this->assertNull($dto->is_robot);
        $this->assertNull($dto->is_mobile);
        $this->assertNull($dto->is_desktop);
        $this->assertNull($dto->is_tablet);
        $this->assertNull($dto->device);
        $this->assertNull($dto->robot);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = ActivityServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

    #[Test]
    public function it_creates_dto_with_payment_id()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'payment_id' => 10,
        ]);

        $this->assertSame(10, $dto->payment_id);
        $this->assertNull($dto->exam_attempt_id);
        $this->assertNull($dto->user_progress_id);
    }

    #[Test]
    public function it_creates_dto_with_array_of_payment_ids()
    {
        $dto = ActivityServiceDTO::fromArray(['payment_id' => [1, 2, 3]]);

        $this->assertSame([1, 2, 3], $dto->payment_id);
    }

    #[Test]
    public function it_defaults_payment_id_to_null_when_omitted()
    {
        $dto = ActivityServiceDTO::fromArray(['activity_type' => ActivityTypes::DELETE->value]);

        $this->assertNull($dto->payment_id);
    }

    #[Test]
    public function it_includes_payment_id_when_converting_to_array()
    {
        $dto = ActivityServiceDTO::fromArray(['payment_id' => 7]);

        $array = $dto->toArray();

        $this->assertArrayHasKey('payment_id', $array);
        $this->assertSame(7, $array['payment_id']);
    }
}
