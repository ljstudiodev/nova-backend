<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\CertificateServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Validators\CertificateValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateValidatorTest extends TestCase
{
    private CertificateValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = app()->make(CertificateValidator::class);
    }

    private function assertInvalid(callable $callback, string $field): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors(), "Esperado erro de validação em '$field', veio: " . json_encode($e->errors()));
            return;
        }

        $this->fail("Esperado ValidationException para o campo '$field'.");
    }

    // ------------------------------------------------------------------
    // GET
    // ------------------------------------------------------------------

    #[Test]
    public function it_accepts_an_empty_get_payload()
    {
        $this->validator->validate(CertificateServiceDTO::fromArray([]), CrudRules::GET);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_accepts_a_full_get_payload()
    {
        $this->validator->validate(CertificateServiceDTO::fromArray([
            'user_id' => 1,
            'course_id' => 2,
            'supervisor_id' => User::factory()->create()->id,
            'is_active' => false,
            'perPage' => 'all',
            'orderColumn' => 'due_date',
            'orderDirection' => 'DESC',
            'created_at' => ['2026-01-01', '2026-12-31'],
            'updated_at' => ['2026-01-01', '2026-12-31'],
        ]), CrudRules::GET);

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('validOrderColumns')]
    public function it_accepts_every_allowed_order_column(string $column)
    {
        $this->validator->validate(CertificateServiceDTO::fromArray(['orderColumn' => $column]), CrudRules::GET);

        $this->addToAssertionCount(1);
    }

    public static function validOrderColumns(): array
    {
        return array_map(fn ($c) => [$c], ['id', 'user_id', 'course_id', 'due_date', 'created_at', 'updated_at']);
    }

    #[Test]
    public function it_rejects_an_unknown_order_column()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['orderColumn' => 'certificate_hash']), CrudRules::GET),
            'orderColumn'
        );
    }

    #[Test]
    public function it_accepts_arrays_of_integers_for_user_and_course()
    {
        $this->validator->validate(
            CertificateServiceDTO::fromArray(['user_id' => [1, '2'], 'course_id' => [3, 4]]),
            CrudRules::GET
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_rejects_an_array_with_non_integer_user_ids()
    {
        try {
            $this->validator->validate(CertificateServiceDTO::fromArray(['user_id' => [1, 'abc']]), CrudRules::GET);
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['The user id must be an integer or an array of integers.'], $e->errors()['user_id']);
        }
    }

    #[Test]
    public function it_rejects_an_array_with_non_integer_course_ids()
    {
        try {
            $this->validator->validate(CertificateServiceDTO::fromArray(['course_id' => [3, 'xyz']]), CrudRules::GET);
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['The course id must be an integer or an array of integers.'], $e->errors()['course_id']);
        }
    }

    #[Test]
    public function it_rejects_a_non_positive_per_page()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['perPage' => '0']), CrudRules::GET),
            'perPage'
        );
    }

    #[Test]
    public function it_rejects_a_created_at_range_with_only_one_date()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['created_at' => ['2026-01-01']]), CrudRules::GET),
            'created_at'
        );
    }

    #[Test]
    public function it_rejects_a_certificate_hash_when_listing()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['certificate_hash' => 'abc']), CrudRules::GET),
            'certificate_hash'
        );
    }

    #[Test]
    public function it_rejects_an_unknown_supervisor_when_listing()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['supervisor_id' => 999999]), CrudRules::GET),
            'supervisor_id'
        );
    }

    // ------------------------------------------------------------------
    // CREATE
    // ------------------------------------------------------------------

    #[Test]
    public function it_accepts_a_valid_create_payload()
    {
        $this->validator->validate(CertificateServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'due_date' => '2027-01-01 00:00:00',
        ]), CrudRules::CREATE);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_requires_user_id_and_course_id_on_create()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['course_id' => Course::factory()->create()->id]), CrudRules::CREATE),
            'user_id'
        );
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray(['user_id' => User::factory()->create()->id]), CrudRules::CREATE),
            'course_id'
        );
    }

    #[Test]
    public function it_rejects_unknown_user_and_course_on_create()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([
                'user_id' => 999999,
                'course_id' => Course::factory()->create()->id,
            ]), CrudRules::CREATE),
            'user_id'
        );
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([
                'user_id' => User::factory()->create()->id,
                'course_id' => 999999,
            ]), CrudRules::CREATE),
            'course_id'
        );
    }

    #[Test]
    public function it_rejects_an_invalid_due_date_on_create()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([
                'user_id' => User::factory()->create()->id,
                'course_id' => Course::factory()->create()->id,
                'due_date' => 'not-a-date',
            ]), CrudRules::CREATE),
            'due_date'
        );
    }

    #[Test]
    public function it_rejects_a_second_active_certificate_for_the_same_user_and_course_with_422()
    {
        $certificate = Certificate::factory()->create();

        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([
                'user_id' => $certificate->user_id,
                'course_id' => $certificate->course_id,
            ]), CrudRules::CREATE),
            'user_id'
        );
    }

    #[Test]
    public function it_allows_a_new_certificate_when_the_previous_one_is_legacy()
    {
        $legacy = Certificate::factory()->legacy()->create();

        $this->validator->validate(CertificateServiceDTO::fromArray([
            'user_id' => $legacy->user_id,
            'course_id' => $legacy->course_id,
        ]), CrudRules::CREATE);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_allows_the_same_user_in_a_different_course()
    {
        $certificate = Certificate::factory()->create();

        $this->validator->validate(CertificateServiceDTO::fromArray([
            'user_id' => $certificate->user_id,
            'course_id' => Course::factory()->create()->id,
        ]), CrudRules::CREATE);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_does_not_raise_a_false_positive_when_course_id_equals_another_user_id()
    {
        // Regressão: a unique de course_id comparava o course_id com o user_id.
        $user = User::factory()->create();
        $course = Course::factory()->create(['id' => $user->id + 100]);
        $other = Course::factory()->create(['id' => $user->id]);
        Certificate::factory()->create(['course_id' => $other->id]);

        $this->validator->validate(CertificateServiceDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]), CrudRules::CREATE);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_does_not_leak_the_unique_rule_between_calls()
    {
        $certificate = Certificate::factory()->create();

        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([
                'user_id' => $certificate->user_id,
                'course_id' => $certificate->course_id,
            ]), CrudRules::CREATE),
            'user_id'
        );

        // Mesma instância, outro par: não pode herdar o filtro do course_id anterior.
        $this->validator->validate(CertificateServiceDTO::fromArray([
            'user_id' => $certificate->user_id,
            'course_id' => Course::factory()->create()->id,
        ]), CrudRules::CREATE);

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('prohibitedOnCreate')]
    public function it_prohibits_system_fields_on_create(string $field, mixed $value)
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([
                'user_id' => User::factory()->create()->id,
                'course_id' => Course::factory()->create()->id,
                $field => $value,
            ]), CrudRules::CREATE),
            $field
        );
    }

    public static function prohibitedOnCreate(): array
    {
        return [
            'certificate_hash' => ['certificate_hash', 'forced-hash'],
            'is_active' => ['is_active', true],
        ];
    }

    // ------------------------------------------------------------------
    // UPDATE
    // ------------------------------------------------------------------

    #[Test]
    public function it_accepts_updating_only_the_due_date()
    {
        $certificate = Certificate::factory()->create();

        $this->validator->validate(
            CertificateServiceDTO::fromArray(['due_date' => '2028-01-01 00:00:00']),
            CrudRules::UPDATE,
            $certificate->id
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_accepts_updating_a_legacy_certificate_in_the_validator()
    {
        // O bloqueio de legado é do service (409), não do validator: a existência considera registros apagados.
        $certificate = Certificate::factory()->legacy()->create();

        $this->validator->validate(
            CertificateServiceDTO::fromArray(['due_date' => '2028-01-01 00:00:00']),
            CrudRules::UPDATE,
            $certificate->id
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_rejects_an_unknown_certificate_on_update()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(
                CertificateServiceDTO::fromArray(['due_date' => '2028-01-01 00:00:00']),
                CrudRules::UPDATE,
                999999
            ),
            'id'
        );
    }

    #[Test]
    #[DataProvider('prohibitedOnUpdate')]
    public function it_prohibits_changing_identity_fields_on_update(string $field, mixed $value)
    {
        $certificate = Certificate::factory()->create();

        $this->assertInvalid(
            fn () => $this->validator->validate(
                CertificateServiceDTO::fromArray([$field => $value]),
                CrudRules::UPDATE,
                $certificate->id
            ),
            $field
        );
    }

    public static function prohibitedOnUpdate(): array
    {
        return [
            'user_id' => ['user_id', 1],
            'course_id' => ['course_id', 1],
            'certificate_hash' => ['certificate_hash', 'forced-hash'],
            'is_active' => ['is_active', true],
        ];
    }

    #[Test]
    public function it_rejects_an_invalid_due_date_on_update()
    {
        $certificate = Certificate::factory()->create();

        $this->assertInvalid(
            fn () => $this->validator->validate(
                CertificateServiceDTO::fromArray(['due_date' => 'not-a-date']),
                CrudRules::UPDATE,
                $certificate->id
            ),
            'due_date'
        );
    }

    // ------------------------------------------------------------------
    // GET_PUBLIC_CERTIFICATE
    // ------------------------------------------------------------------

    #[Test]
    public function it_accepts_an_existing_certificate_hash()
    {
        $certificate = Certificate::factory()->create();

        $this->validator->validate(
            CertificateServiceDTO::fromArray(['certificate_hash' => $certificate->certificate_hash]),
            CustomRules::GET_PUBLIC_CERTIFICATE
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_accepts_the_hash_of_a_legacy_certificate()
    {
        $certificate = Certificate::factory()->legacy()->create();

        $this->validator->validate(
            CertificateServiceDTO::fromArray(['certificate_hash' => $certificate->certificate_hash]),
            CustomRules::GET_PUBLIC_CERTIFICATE
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_rejects_an_unknown_or_missing_certificate_hash()
    {
        $this->assertInvalid(
            fn () => $this->validator->validate(
                CertificateServiceDTO::fromArray(['certificate_hash' => 'does-not-exist']),
                CustomRules::GET_PUBLIC_CERTIFICATE
            ),
            'certificate_hash'
        );
        $this->assertInvalid(
            fn () => $this->validator->validate(CertificateServiceDTO::fromArray([]), CustomRules::GET_PUBLIC_CERTIFICATE),
            'certificate_hash'
        );
    }
}
