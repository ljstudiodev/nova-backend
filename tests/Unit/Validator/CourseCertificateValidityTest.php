<?php

namespace Tests\Unit\Validator;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Service\Course\CourseServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Http\Resources\CourseResource;
use App\Http\Resources\Nested\CourseNestedResource;
use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Implementation\Course\CourseRepository;
use App\Validators\Course\CourseValidator;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Validade do certificado configurada no curso (courses.certificate_validity_months).
 */
class CourseCertificateValidityTest extends TestCase
{
    private CourseValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CourseValidator();
    }

    private function createPayload(array $overrides = []): CourseServiceDTO
    {
        return CourseServiceDTO::fromArray($overrides + [
            'name' => 'Curso ' . uniqid(),
            'training_id' => Training::factory()->create()->id,
            'created_by' => User::factory()->create()->id,
            'instructor_id' => User::factory()->create()->id,
            'supervisor_id' => User::factory()->create()->id,
            'price' => 100,
            'workload' => 40,
        ]);
    }

    // ------------------------------------------------------------------
    // DTOs
    // ------------------------------------------------------------------

    #[Test]
    public function the_service_dto_carries_the_validity()
    {
        $dto = CourseServiceDTO::fromArray(['certificate_validity_months' => 12]);

        $this->assertSame(12, $dto->certificate_validity_months);
        $this->assertSame(12, $dto->toArray()['certificate_validity_months']);
    }

    #[Test]
    public function the_service_dto_defaults_the_validity_to_null()
    {
        $this->assertNull(CourseServiceDTO::fromArray([])->certificate_validity_months);
    }

    #[Test]
    public function the_repository_dto_carries_the_validity()
    {
        $dto = CourseRepositoryDTO::fromArray(['certificate_validity_months' => 6]);

        $this->assertSame(6, $dto->certificate_validity_months);
        $this->assertSame(6, $dto->toArray()['certificate_validity_months']);
    }

    #[Test]
    public function the_repository_dto_defaults_the_validity_to_null()
    {
        $this->assertNull(CourseRepositoryDTO::fromArray([])->certificate_validity_months);
    }

    // ------------------------------------------------------------------
    // Validator: create
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('validValidities')]
    public function create_accepts_a_positive_integer_or_null(?int $months)
    {
        $this->validator->validate(CrudRules::CREATE, $this->createPayload(['certificate_validity_months' => $months]));

        $this->addToAssertionCount(1);
    }

    public static function validValidities(): array
    {
        return [
            'null (never expires)' => [null],
            'one month' => [1],
            'one year' => [12],
            'five years' => [60],
        ];
    }

    #[Test]
    public function create_accepts_a_payload_without_the_validity()
    {
        $this->validator->validate(CrudRules::CREATE, $this->createPayload());

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('invalidValidities')]
    public function create_rejects_zero_and_negative_validities(int $months)
    {
        try {
            $this->validator->validate(CrudRules::CREATE, $this->createPayload(['certificate_validity_months' => $months]));
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('certificate_validity_months', $e->errors());
        }
    }

    public static function invalidValidities(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'very negative' => [-120],
        ];
    }

    // ------------------------------------------------------------------
    // Validator: update
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('validValidities')]
    public function update_accepts_a_positive_integer_or_null(?int $months)
    {
        $course = Course::factory()->create();

        $this->validator->validate(
            CrudRules::UPDATE,
            CourseServiceDTO::fromArray(['certificate_validity_months' => $months]),
            $course->id
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('invalidValidities')]
    public function update_rejects_zero_and_negative_validities(int $months)
    {
        $course = Course::factory()->create();

        try {
            $this->validator->validate(
                CrudRules::UPDATE,
                CourseServiceDTO::fromArray(['certificate_validity_months' => $months]),
                $course->id
            );
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('certificate_validity_months', $e->errors());
        }
    }

    // ------------------------------------------------------------------
    // Validator: list (a validade não é filtro)
    // ------------------------------------------------------------------

    #[Test]
    public function list_prohibits_filtering_by_the_validity()
    {
        try {
            $this->validator->validate(CrudRules::GET, CourseServiceDTO::fromArray(['certificate_validity_months' => 12]));
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('certificate_validity_months', $e->errors());
        }
    }

    #[Test]
    public function list_accepts_ordering_by_the_validity()
    {
        $this->validator->validate(CrudRules::GET, CourseServiceDTO::fromArray(['orderColumn' => 'certificate_validity_months']));

        $this->addToAssertionCount(1);
    }

    // ------------------------------------------------------------------
    // Persistência
    // ------------------------------------------------------------------

    #[Test]
    public function the_column_exists_and_is_nullable()
    {
        $this->assertTrue(Schema::hasColumn('courses', 'certificate_validity_months'));
        $this->assertNull(Course::factory()->create()->fresh()->certificate_validity_months);
    }

    #[Test]
    public function the_repository_creates_a_course_with_the_validity()
    {
        $repository = app()->make(CourseRepository::class);

        $course = $repository->create(CourseRepositoryDTO::fromArray([
            'name' => 'Com validade',
            'training_id' => Training::factory()->create()->id,
            'created_by' => User::factory()->create()->id,
            'instructor_id' => User::factory()->create()->id,
            'supervisor_id' => User::factory()->create()->id,
            'price' => 100,
            'workload' => 40,
            'certificate_validity_months' => 18,
        ]));

        $this->assertSame(18, $course->certificate_validity_months);
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'certificate_validity_months' => 18]);
    }

    #[Test]
    public function the_repository_updates_the_validity()
    {
        $repository = app()->make(CourseRepository::class);
        $course = Course::factory()->create(['certificate_validity_months' => 6]);

        $updated = $repository->update(CourseRepositoryDTO::fromArray(['certificate_validity_months' => 24]), $course);

        $this->assertSame(24, $updated->certificate_validity_months);
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'certificate_validity_months' => 24]);
    }

    #[Test]
    public function the_validity_is_mass_assignable_on_the_model()
    {
        $this->assertContains('certificate_validity_months', (new Course())->getFillable());
    }

    // ------------------------------------------------------------------
    // Resources
    // ------------------------------------------------------------------

    #[Test]
    public function the_course_resource_exposes_the_validity()
    {
        $course = Course::factory()->create(['certificate_validity_months' => 12]);
        $course->load(['training', 'nodes', 'instructor', 'supervisor']);

        $array = (new CourseResource($course))->toArray(Request::create('/'));

        $this->assertArrayHasKey('certificate_validity_months', $array);
        $this->assertSame(12, $array['certificate_validity_months']);
    }

    #[Test]
    public function the_course_resource_exposes_null_when_the_course_never_expires()
    {
        $course = Course::factory()->create();
        $course->load(['training', 'nodes', 'instructor', 'supervisor']);

        $array = (new CourseResource($course))->toArray(Request::create('/'));

        $this->assertArrayHasKey('certificate_validity_months', $array);
        $this->assertNull($array['certificate_validity_months']);
    }

    #[Test]
    public function the_nested_course_resource_exposes_the_validity()
    {
        $course = Course::factory()->create(['certificate_validity_months' => 3]);
        $course->load('nodes');

        $array = (new CourseNestedResource($course))->toArray(Request::create('/'));

        $this->assertSame(3, $array['certificate_validity_months']);
    }
}
