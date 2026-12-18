<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Entity\EntityUpdateRequest;
use App\Http\Requests\Lesson\LessonUpdateRequest;
use App\Http\Requests\Newsletter\NewsletterUpdateRequest;
use App\Http\Requests\Tenant\TenantUpdateRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Os PATCH de entity, tenant, newsletter e lesson só aceitam as flags remove_* (boolean).
 * As colunas de mídia deixam de ser aceitas do cliente: só o webhook do Azure as grava.
 */
class RemoveMediaFlagsRequestRulesTest extends TestCase
{
    /** @return array<string, array{class-string<FormRequest>, string[], string[]}> */
    public static function requests(): array
    {
        return [
            'entity' => [EntityUpdateRequest::class, ['remove_logo'], ['logo']],
            'tenant' => [TenantUpdateRequest::class, ['remove_logo', 'remove_icon', 'remove_video_intro'], ['logo', 'icon', 'video_path']],
            'newsletter' => [NewsletterUpdateRequest::class, ['remove_media'], ['media_path']],
            'lesson' => [LessonUpdateRequest::class, ['remove_thumbnail', 'remove_video'], ['thumbnail_path', 'video_path']],
        ];
    }

    public static function validBooleans(): array
    {
        return ['true' => [true], 'false' => [false], '1' => [1], '0' => [0], '"1"' => ['1'], '"0"' => ['0']];
    }

    public static function invalidValues(): array
    {
        return ['string' => ['yes'], 'array' => [['x']], 'number' => [5], 'null' => [null]];
    }

    private function validated(string $requestClass, array $data): array
    {
        $user = User::factory()->create();
        $user->assignRole(RoleNames::ADMIN->value);
        $this->actingAs($user, 'api');

        /** @var FormRequest $request */
        $request = $requestClass::create('/api/x/1', 'PATCH', $data);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);
        $request->setValidator($this->app['validator']->make($data, $request->rules()));

        return $request->validated();
    }

    #[Test]
    #[DataProvider('requests')]
    public function it_accepts_each_flag_as_a_boolean_or_omitted(string $requestClass, array $flags, array $columns): void
    {
        foreach ($flags as $flag) {
            foreach (self::validBooleans() as [$value]) {
                $this->assertArrayHasKey($flag, $this->validated($requestClass, [$flag => $value]));
            }
        }

        $this->assertSame([], $this->validated($requestClass, []));
    }

    #[Test]
    #[DataProvider('requests')]
    public function it_rejects_a_non_boolean_flag(string $requestClass, array $flags, array $columns): void
    {
        foreach ($flags as $flag) {
            foreach (self::invalidValues() as $label => [$value]) {
                try {
                    $this->validated($requestClass, [$flag => $value]);
                    $this->fail("{$flag} accepted a {$label} value");
                } catch (ValidationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    #[Test]
    #[DataProvider('requests')]
    public function it_discards_the_media_columns_sent_by_the_client(string $requestClass, array $flags, array $columns): void
    {
        $payload = array_fill_keys($columns, '/blobServices/default/containers/c/blobs/x/1/file.png');

        $validated = $this->validated($requestClass, $payload);

        foreach ($columns as $column) {
            $this->assertArrayNotHasKey($column, $validated);
        }
    }
}
