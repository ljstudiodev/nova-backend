<?php

namespace Rules\AzureBlobRules;

use App\Enums\AzureBlobOriginRequest;
use App\Rules\AzureBlobRules\AzureBlobOriginIsValidModelRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobOriginIsValidModelRuleTest extends TestCase
{
    private AzureBlobOriginIsValidModelRule $rule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rule = new AzureBlobOriginIsValidModelRule();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Invokes the rule and returns [failWasCalled, failMessage].
     */
    private function runRule(mixed $value): array
    {
        $failCalled  = false;
        $failMessage = null;

        $this->rule->validate(
            attribute: 'origin',
            value:     $value,
            fail:      function (string $message) use (&$failCalled, &$failMessage): void {
                $failCalled  = true;
                $failMessage = $message;
            }
        );

        return [$failCalled, $failMessage];
    }

    // -------------------------------------------------------------------------
    // Valid origins — every AzureBlobOriginRequest case maps to a real Model
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('validOriginProvider')]
    public function it_passes_for_every_valid_origin_request(string $origin): void
    {
        [$failCalled] = $this->runRule($origin);

        $this->assertFalse($failCalled, "Expected rule to pass for origin '{$origin}'.");
    }

    public static function validOriginProvider(): array
    {
        return array_map(
            fn (AzureBlobOriginRequest $case) => [$case->value],
            AzureBlobOriginRequest::cases()
        );
    }

    // -------------------------------------------------------------------------
    // Origin not in enum — rule must return early without calling $fail
    // (the Enum rule before it already handles the error; this rule is defensive)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_returns_early_and_does_not_fail_for_origin_not_in_enum(): void
    {
        [$failCalled] = $this->runRule('not_a_valid_origin');

        $this->assertFalse($failCalled);
    }

    #[Test]
    public function it_returns_early_for_empty_string_origin(): void
    {
        [$failCalled] = $this->runRule('');

        $this->assertFalse($failCalled);
    }

    #[Test]
    public function it_returns_early_for_null_origin(): void
    {
        [$failCalled] = $this->runRule(null);

        $this->assertFalse($failCalled);
    }

    // -------------------------------------------------------------------------
    // Fail path — getModelFromOrigin() returns a non-Model object
    //
    // All current AzureBlobOriginRequest cases return valid Model instances,
    // so this branch is a defensive guard for future enum cases.
    // We use an anonymous subclass to override resolveModel() and simulate
    // a broken origin without touching the enum or the production code flow.
    // -------------------------------------------------------------------------

    #[Test]
    public function it_calls_fail_when_origin_does_not_resolve_to_a_valid_model(): void
    {
        $rule = new class extends AzureBlobOriginIsValidModelRule {
            protected function resolveModel(AzureBlobOriginRequest $origin): mixed
            {
                return new \stdClass(); // intentionally NOT a Model
            }
        };

        $failCalled  = false;
        $failMessage = null;

        $rule->validate(
            attribute: 'origin',
            value:     AzureBlobOriginRequest::LESSON->value,
            fail:      function (string $message) use (&$failCalled, &$failMessage): void {
                $failCalled  = true;
                $failMessage = $message;
            }
        );

        $this->assertTrue($failCalled);
        $this->assertStringContainsString('not a valid model', $failMessage);
    }
}
