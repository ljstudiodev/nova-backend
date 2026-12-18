<?php

namespace Tests\Unit\Rules;

use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Rules\ExtensionForMimeRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExtensionForMimeRuleTest extends TestCase
{
    private function makeDto(array $overrides = []): AzureSasGeneratorServiceDTO
    {
        return AzureSasGeneratorServiceDTO::fromArray(array_merge([
            'mime' => 'image/jpeg',
            'extension' => 'jpg',
            'origin' => 'entities',
            'origin_id' => 1,
            'input_alias' => 'logo',
            'sas_permission' => 'r',
            'generator_action' => 'SomeAction',
        ], $overrides));
    }

    #[Test]
    public function it_does_nothing_when_mime_is_null(): void
    {
        $dto = $this->makeDto(['mime' => null]);
        $rule = new ExtensionForMimeRule($dto);

        $failed = false;
        $rule->validate('extension', 'pdf', function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function it_does_nothing_when_mime_is_empty_string(): void
    {
        $dto = $this->makeDto(['mime' => '']);
        $rule = new ExtensionForMimeRule($dto);

        $failed = false;
        $rule->validate('extension', 'pdf', function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function it_does_not_fail_when_extension_matches_mime(): void
    {
        $dto = $this->makeDto(['mime' => 'image/jpeg']);
        $rule = new ExtensionForMimeRule($dto);

        $failed = false;
        $rule->validate('extension', 'jpg', function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function it_fails_when_extension_does_not_match_mime(): void
    {
        $dto = $this->makeDto(['mime' => 'image/jpeg']);
        $rule = new ExtensionForMimeRule($dto);

        $failMessage = null;
        $rule->validate('extension', 'pdf', function (string $message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertSame("Extension 'pdf' do not corresponds to type 'image/jpeg'.", $failMessage);
    }
}
