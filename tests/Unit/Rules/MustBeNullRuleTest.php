<?php

namespace Tests\Unit\Rules;

use App\Rules\MustBeNullRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MustBeNullRuleTest extends TestCase
{
    private function getErrors(mixed $value): array
    {
        $errors = [];
        (new MustBeNullRule())->validate('errorCode', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_null()
    {
        $this->assertEmpty($this->getErrors(null));
    }

    #[Test]
    public function it_fails_for_string_value()
    {
        $errors = $this->getErrors('ERR_001');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('must be null', $errors[0]);
        $this->assertStringContainsString('ERR_001', $errors[0]);
    }

    #[Test]
    public function it_fails_for_empty_string()
    {
        $this->assertNotEmpty($this->getErrors(''));
    }

    #[Test]
    public function it_fails_for_array_value_and_encodes_it_in_message()
    {
        $errors = $this->getErrors(['a' => 1]);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString(json_encode(['a' => 1]), $errors[0]);
    }
}
