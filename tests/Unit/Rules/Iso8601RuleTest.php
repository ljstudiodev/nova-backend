<?php

namespace Tests\Unit\Rules;

use App\Rules\Iso8601Rule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Iso8601RuleTest extends TestCase
{
    private function getErrors(mixed $value): array
    {
        $errors = [];
        (new Iso8601Rule())->validate('emittedAt', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_basic_iso8601_datetime()
    {
        $this->assertEmpty($this->getErrors('2026-03-12T19:00:00'));
    }

    #[Test]
    public function it_passes_for_datetime_with_zulu_suffix()
    {
        $this->assertEmpty($this->getErrors('2026-03-12T19:00:00Z'));
    }

    #[Test]
    public function it_passes_for_datetime_with_milliseconds_and_zulu()
    {
        $this->assertEmpty($this->getErrors('2026-03-12T19:00:00.000Z'));
    }

    #[Test]
    public function it_passes_for_datetime_with_timezone_offset()
    {
        $this->assertEmpty($this->getErrors('2026-03-12T19:00:00-03:00'));
    }

    #[Test]
    public function it_fails_for_date_only()
    {
        $errors = $this->getErrors('2026-03-12');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('must be in format ISO 8601', $errors[0]);
    }

    #[Test]
    public function it_fails_for_brazilian_date_format()
    {
        $this->assertNotEmpty($this->getErrors('12/03/2026 19:00:00'));
    }

    #[Test]
    public function it_fails_for_garbage_string()
    {
        $this->assertNotEmpty($this->getErrors('not-a-date'));
    }
}
