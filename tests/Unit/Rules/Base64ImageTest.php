<?php

namespace Tests\Unit\Rules;

use App\Rules\Base64ImageRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Base64ImageTest extends TestCase
{
    private function makeBase64(string $type, int $bytes = 100): string
    {
        return "data:image/{$type};base64," . base64_encode(str_repeat('x', $bytes));
    }

    private function getErrors(mixed $value): array
    {
        $errors = [];
        (new Base64ImageRule())->validate('signature', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_valid_png_base64()
    {
        $this->assertEmpty($this->getErrors($this->makeBase64('png')));
    }

    #[Test]
    public function it_passes_for_valid_jpg_base64()
    {
        $this->assertEmpty($this->getErrors($this->makeBase64('jpg')));
    }

    #[Test]
    public function it_passes_for_valid_jpeg_base64()
    {
        $this->assertEmpty($this->getErrors($this->makeBase64('jpeg')));
    }

    #[Test]
    public function it_passes_for_valid_webp_base64()
    {
        $this->assertEmpty($this->getErrors($this->makeBase64('webp')));
    }

    #[Test]
    public function it_fails_for_unsupported_image_type()
    {
        $errors = $this->getErrors($this->makeBase64('gif'));
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('não é uma imagem base64 válida', $errors[0]);
    }

    #[Test]
    public function it_fails_for_missing_data_uri_prefix()
    {
        $errors = $this->getErrors(base64_encode(str_repeat('x', 100)));
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('não é uma imagem base64 válida', $errors[0]);
    }

    #[Test]
    public function it_fails_for_plain_string()
    {
        $errors = $this->getErrors('not_a_valid_image_string');
        $this->assertNotEmpty($errors);
    }

    #[Test]
    public function it_fails_for_invalid_base64_encoding()
    {
        $errors = $this->getErrors('data:image/png;base64,!!!invalid!!!');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('invalid base64', $errors[0]);
    }

    #[Test]
    public function it_fails_when_image_exceeds_200kb()
    {
        $errors = $this->getErrors($this->makeBase64('png', 201 * 1024));
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('200KB', $errors[0]);
    }

    #[Test]
    public function it_passes_at_exactly_200kb()
    {
        $this->assertEmpty($this->getErrors($this->makeBase64('png', 200 * 1024)));
    }

    #[Test]
    public function it_passes_for_small_image()
    {
        $this->assertEmpty($this->getErrors($this->makeBase64('jpeg', 1024)));
    }
}
