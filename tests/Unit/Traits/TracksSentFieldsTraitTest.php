<?php

namespace Tests\Unit\Traits;

use App\Traits\TracksSentFieldsTrait;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TracksSentFieldsTraitTest extends TestCase
{
    /**
     * DTO fake: toArray() sempre devolve todas as colunas (inclusive null/false),
     * quem decide o que "foi enviado" e o parametro $sent.
     */
    private function dto(array $sent): object
    {
        return new class($sent) {
            use TracksSentFieldsTrait;

            public function __construct(public array $sent = []) {}

            public function toArray(): array
            {
                return [
                    'name' => 'nome',
                    'description' => null,
                    'is_active' => false,
                    'order' => 0,
                ];
            }
        };
    }

    #[Test]
    public function has_returns_true_only_for_fields_that_were_sent()
    {
        $dto = $this->dto(['name', 'description']);

        $this->assertTrue($dto->has('name'));
        $this->assertTrue($dto->has('description'));
        $this->assertFalse($dto->has('is_active'));
        $this->assertFalse($dto->has('unknown'));
    }

    #[Test]
    public function has_is_strict_about_the_field_name()
    {
        $dto = $this->dto(['order']);

        $this->assertTrue($dto->has('order'));
        $this->assertFalse($dto->has('0'));
        $this->assertFalse($dto->has('ORDER'));
    }

    #[Test]
    public function to_update_array_returns_only_the_fields_that_were_sent()
    {
        $dto = $this->dto(['name']);

        $this->assertSame(['name' => 'nome'], $dto->toUpdateArray());
    }

    #[Test]
    public function to_update_array_keeps_explicit_null_false_and_zero()
    {
        $dto = $this->dto(['description', 'is_active', 'order']);

        $this->assertSame([
            'description' => null,
            'is_active' => false,
            'order' => 0,
        ], $dto->toUpdateArray());
    }

    #[Test]
    public function to_update_array_is_empty_when_nothing_was_sent()
    {
        $this->assertSame([], $this->dto([])->toUpdateArray());
    }

    #[Test]
    public function to_update_array_ignores_sent_keys_that_are_not_columns_of_the_dto()
    {
        // ex.: "courses", "groups" e "role" vem na request mas nao estao no toArray() do DTO de repository
        $dto = $this->dto(['name', 'courses', 'role']);

        $this->assertSame(['name' => 'nome'], $dto->toUpdateArray());
    }

    #[Test]
    public function to_update_array_does_not_depend_on_the_order_of_the_sent_fields()
    {
        $a = $this->dto(['order', 'name'])->toUpdateArray();
        $b = $this->dto(['name', 'order'])->toUpdateArray();

        $this->assertEqualsCanonicalizing($a, $b);
        $this->assertSame(['name', 'order'], array_values(array_intersect(['name', 'order'], array_keys($a))));
    }

    #[Test]
    public function to_array_is_not_affected_by_the_trait()
    {
        $this->assertSame(
            ['name' => 'nome', 'description' => null, 'is_active' => false, 'order' => 0],
            $this->dto(['name'])->toArray()
        );
    }
}
