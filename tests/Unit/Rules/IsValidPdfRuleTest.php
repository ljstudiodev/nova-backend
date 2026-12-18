<?php

namespace Tests\Unit\Rules;

use App\Rules\IsValidPdfRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IsValidPdfRuleTest extends TestCase
{
    private function getErrors(mixed $value): array
    {
        $errors = [];
        (new IsValidPdfRule())->validate('docBin', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_content_starting_with_pdf_signature()
    {
        $this->assertEmpty($this->getErrors('%PDF-1.4 rest of binary content'));
    }

    #[Test]
    public function it_fails_for_html_content()
    {
        $errors = $this->getErrors('<html><body>error</body></html>');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('is not a valid PDF', $errors[0]);
    }

    #[Test]
    public function it_fails_for_empty_string()
    {
        $this->assertNotEmpty($this->getErrors(''));
    }

    #[Test]
    public function it_fails_for_pdf_signature_not_at_start()
    {
        $this->assertNotEmpty($this->getErrors('garbage %PDF-1.4'));
    }
}
