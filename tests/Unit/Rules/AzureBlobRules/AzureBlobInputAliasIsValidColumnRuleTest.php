<?php

namespace Rules\AzureBlobRules;

use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Rules\AzureBlobRules\AzureBlobInputAliasIsValidColumnRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobInputAliasIsValidColumnRuleTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    /**
     * Instantiates the rule for a given origin string, invokes validate(),
     * and returns [failWasCalled, failMessage].
     */
    private function runRule(string $modelString, mixed $alias): array
    {
        $failCalled  = false;
        $failMessage = null;

        (new AzureBlobInputAliasIsValidColumnRule($modelString))->validate(
            attribute: 'input_alias',
            value:     $alias,
            fail:      function (string $message) use (&$failCalled, &$failMessage): void {
                $failCalled  = true;
                $failMessage = $message;
            }
        );

        return [$failCalled, $failMessage];
    }

    // -------------------------------------------------------------------------
    // Happy path — valid origin + alias whose column exists in the table
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('validCombinationsProvider')]
    public function it_passes_when_column_exists_in_table(string $origin, string $alias): void
    {
        [$failCalled] = $this->runRule($origin, $alias);

        $this->assertFalse(
            $failCalled,
            "Expected rule to pass for origin='{$origin}' alias='{$alias}'."
        );
    }

    /**
     * Only origin+alias pairs where the mapped column actually exists
     * in the model's database table.
     */
    public static function validCombinationsProvider(): array
    {
        return [
            'lessons → video_path'              => [AzureBlobOriginRequest::LESSON->value,             AzureBlobDatabaseColumnAliases::VIDEO->value],
            'lesson_attachments → file_path'    => [AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,  AzureBlobDatabaseColumnAliases::ATTACHMENTS->value],
            'tenants → logo'                    => [AzureBlobOriginRequest::TENANT->value,              AzureBlobDatabaseColumnAliases::LOGO->value],
            'tenants → icon'                    => [AzureBlobOriginRequest::TENANT->value,              AzureBlobDatabaseColumnAliases::ICON->value],
            'newsletters → media_path'          => [AzureBlobOriginRequest::NEWSLETTER->value,          AzureBlobDatabaseColumnAliases::MEDIA->value],
            'entities → logo'                   => [AzureBlobOriginRequest::ENTITY->value,              AzureBlobDatabaseColumnAliases::LOGO->value],
            'tenants → video_path (video_intro)' => [AzureBlobOriginRequest::TENANT->value,             AzureBlobDatabaseColumnAliases::VIDEO_INTRO->value],
            'courses → video_path (video_intro)' => [AzureBlobOriginRequest::COURSE->value,             AzureBlobDatabaseColumnAliases::VIDEO_INTRO->value],
            'courses → thumbnail_path'          => [AzureBlobOriginRequest::COURSE->value,             AzureBlobDatabaseColumnAliases::THUMBNAIL->value],
        ];
    }

    // -------------------------------------------------------------------------
    // Fail path — valid origin + valid alias whose column is MISSING in the table
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('missingColumnCombinationsProvider')]
    public function it_fails_when_column_does_not_exist_in_table(
        string $origin,
        string $alias,
        string $expectedColumn,
        string $expectedTable,
    ): void {
        [$failCalled, $failMessage] = $this->runRule($origin, $alias);

        $this->assertTrue($failCalled);
        $this->assertStringContainsString($expectedColumn, $failMessage);
        $this->assertStringContainsString($expectedTable,  $failMessage);
    }

    public static function missingColumnCombinationsProvider(): array
    {
        return [
            'lessons does not have file_path'           => [AzureBlobOriginRequest::LESSON->value,             AzureBlobDatabaseColumnAliases::ATTACHMENTS->value, 'file_path',   'lessons'],
            'lessons does not have icon'                => [AzureBlobOriginRequest::LESSON->value,             AzureBlobDatabaseColumnAliases::ICON->value,        'icon',        'lessons'],
            'lesson_attachments does not have video_path' => [AzureBlobOriginRequest::LESSON_ATTACHMENTS->value, AzureBlobDatabaseColumnAliases::VIDEO->value,       'video_path',  'lesson_attachments'],
            'newsletters does not have file_path'       => [AzureBlobOriginRequest::NEWSLETTER->value,         AzureBlobDatabaseColumnAliases::ATTACHMENTS->value, 'file_path',   'newsletters'],
            'tenants does not have thumbnail_path'     => [AzureBlobOriginRequest::TENANT->value,             AzureBlobDatabaseColumnAliases::THUMBNAIL->value,   'thumbnail_path', 'tenants'],
            'courses does not have logo'               => [AzureBlobOriginRequest::COURSE->value,             AzureBlobDatabaseColumnAliases::LOGO->value,        'logo',         'courses'],
            'courses does not have icon'               => [AzureBlobOriginRequest::COURSE->value,             AzureBlobDatabaseColumnAliases::ICON->value,        'icon',         'courses'],
        ];
    }

    // -------------------------------------------------------------------------
    // Early-return guards — origin or alias not in enum → $fail must NOT be called
    // -------------------------------------------------------------------------

    #[Test]
    public function it_returns_early_when_origin_is_not_a_valid_enum_value(): void
    {
        [$failCalled] = $this->runRule('not_a_valid_origin', AzureBlobDatabaseColumnAliases::VIDEO->value);

        $this->assertFalse($failCalled);
    }

    #[Test]
    public function it_returns_early_when_alias_is_not_a_valid_enum_value(): void
    {
        [$failCalled] = $this->runRule(AzureBlobOriginRequest::LESSON->value, 'not_a_valid_alias');

        $this->assertFalse($failCalled);
    }

    #[Test]
    public function it_returns_early_when_both_origin_and_alias_are_invalid(): void
    {
        [$failCalled] = $this->runRule('bad_origin', 'bad_alias');

        $this->assertFalse($failCalled);
    }

    #[Test]
    public function it_returns_early_for_empty_origin(): void
    {
        [$failCalled] = $this->runRule('', AzureBlobDatabaseColumnAliases::VIDEO->value);

        $this->assertFalse($failCalled);
    }

    #[Test]
    public function it_returns_early_for_empty_alias(): void
    {
        [$failCalled] = $this->runRule(AzureBlobOriginRequest::LESSON->value, '');

        $this->assertFalse($failCalled);
    }
}
