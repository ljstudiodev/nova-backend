<?php

namespace Tests\Unit\Rules;

use App\Enums\NfseStatus;
use App\Rules\IsValidNfseStatusValueRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IsValidNfseStatusValueRuleTest extends TestCase
{
    private function getErrors(NfseStatus $status, mixed $value): array
    {
        $errors = [];
        (new IsValidNfseStatusValueRule($status))->validate('status', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_when_value_matches_expected_status()
    {
        $this->assertEmpty($this->getErrors(NfseStatus::ISSUED, NfseStatus::ISSUED->value));
    }

    #[Test]
    public function it_fails_when_value_does_not_match_expected_status()
    {
        $errors = $this->getErrors(NfseStatus::ISSUED, NfseStatus::CANCELED->value);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('must be equal to issued', $errors[0]);
    }

    #[Test]
    public function it_fails_for_null_value()
    {
        $this->assertNotEmpty($this->getErrors(NfseStatus::QUEUED, null));
    }

    #[Test]
    public function it_fails_for_prefixed_event_string()
    {
        $this->assertNotEmpty($this->getErrors(NfseStatus::ISSUED, 'nfse.issued'));
    }
}
