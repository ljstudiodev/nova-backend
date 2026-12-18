<?php

namespace Repository;

use App\DTO\Repository\CertificateRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Repositories\Implementation\CertificateRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateRepositoryTest extends TestCase
{
    private CertificateRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(CertificateRepository::class);
    }

    private function listDto(array $filters = []): CertificateRepositoryDTO
    {
        return CertificateRepositoryDTO::fromArray($filters + ['perPage' => 'all']);
    }

    // ------------------------------------------------------------------
    // getCertificates
    // ------------------------------------------------------------------

    #[Test]
    public function it_lists_only_active_certificates_by_default()
    {
        $active = Certificate::factory()->create();
        Certificate::factory()->legacy()->create();

        $result = $this->repository->getCertificates($this->listDto());

        $this->assertSame([$active->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_lists_only_legacy_certificates_when_is_active_is_false()
    {
        Certificate::factory()->create();
        $legacy = Certificate::factory()->legacy()->create();

        $result = $this->repository->getCertificates($this->listDto(['is_active' => false]));

        $this->assertSame([$legacy->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_lists_only_active_certificates_when_is_active_is_true()
    {
        $active = Certificate::factory()->create();
        Certificate::factory()->legacy()->create();

        $result = $this->repository->getCertificates($this->listDto(['is_active' => true]));

        $this->assertSame([$active->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_a_single_user_id()
    {
        $user = User::factory()->create();
        $mine = Certificate::factory()->create(['user_id' => $user->id]);
        Certificate::factory()->create();

        $result = $this->repository->getCertificates($this->listDto(['user_id' => $user->id]));

        $this->assertSame([$mine->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_an_array_of_user_ids_and_an_array_of_course_ids()
    {
        $a = Certificate::factory()->create();
        $b = Certificate::factory()->create();
        Certificate::factory()->create();

        $byUsers = $this->repository->getCertificates($this->listDto(['user_id' => [$a->user_id, $b->user_id]]));
        $byCourses = $this->repository->getCertificates($this->listDto(['course_id' => [$a->course_id, $b->course_id]]));

        $this->assertEqualsCanonicalizing([$a->id, $b->id], $byUsers->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $byCourses->pluck('id')->all());
    }

    #[Test]
    public function the_supervisor_filter_also_finds_certificates_of_soft_deleted_courses()
    {
        $supervisor = User::factory()->create();
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);
        $course->delete();

        $result = $this->repository->getCertificates($this->listDto(['supervisor_id' => $supervisor->id]));

        $this->assertSame([$certificate->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_course_id()
    {
        $course = Course::factory()->create();
        $mine = Certificate::factory()->create(['course_id' => $course->id]);
        Certificate::factory()->create();

        $result = $this->repository->getCertificates($this->listDto(['course_id' => $course->id]));

        $this->assertSame([$mine->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_the_supervisor_of_the_course()
    {
        $supervisor = User::factory()->create();
        $supervised = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        $other = Course::factory()->create();
        $mine = Certificate::factory()->create(['course_id' => $supervised->id]);
        Certificate::factory()->create(['course_id' => $other->id]);

        $result = $this->repository->getCertificates($this->listDto(['supervisor_id' => $supervisor->id]));

        $this->assertSame([$mine->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_expired_certificates_strictly_before_the_given_date()
    {
        $yesterday = Certificate::factory()->dueAt(now()->subDay())->create();
        Certificate::factory()->dueAt(now()->endOfDay())->create();   // vence hoje: ainda válido
        Certificate::factory()->dueAt(now()->addDays(10))->create();
        Certificate::factory()->create();                              // sem validade

        $result = $this->repository->getCertificates($this->listDto([
            'due_date' => now()->format('Y-m-d'),
        ]));

        $this->assertSame([$yesterday->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_never_returns_certificates_without_due_date_in_the_expired_filter()
    {
        Certificate::factory()->count(2)->create(['due_date' => null]);

        $result = $this->repository->getCertificates($this->listDto([
            'due_date' => now()->addYears(50)->format('Y-m-d'),
        ]));

        $this->assertCount(0, $result);
    }

    #[Test]
    public function it_filters_by_created_at_range()
    {
        $inside = Certificate::factory()->create(['created_at' => '2026-03-15 10:00:00']);
        Certificate::factory()->create(['created_at' => '2025-01-01 10:00:00']);

        $result = $this->repository->getCertificates($this->listDto([
            'created_at' => ['2026-03-01', '2026-03-31 23:59:59'],
        ]));

        $this->assertSame([$inside->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_updated_at_range()
    {
        $inside = Certificate::factory()->create();
        $inside->updated_at = '2026-06-10 10:00:00';
        $inside->saveQuietly();
        $outside = Certificate::factory()->create();
        $outside->updated_at = '2024-06-10 10:00:00';
        $outside->saveQuietly();

        $result = $this->repository->getCertificates($this->listDto([
            'updated_at' => ['2026-06-01', '2026-06-30 23:59:59'],
        ]));

        $this->assertSame([$inside->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_orders_by_id_ascending_by_default()
    {
        $first = Certificate::factory()->create();
        $second = Certificate::factory()->create();

        $result = $this->repository->getCertificates($this->listDto());

        $this->assertSame([$first->id, $second->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_orders_by_the_given_column_and_direction()
    {
        $first = Certificate::factory()->create();
        $second = Certificate::factory()->create();

        $result = $this->repository->getCertificates($this->listDto([
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::DESC,
        ]));

        $this->assertSame([$second->id, $first->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_paginates_with_ten_items_by_default()
    {
        Certificate::factory()->count(12)->create();

        $result = $this->repository->getCertificates(CertificateRepositoryDTO::fromArray([]));

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(10, $result->items());
        $this->assertSame(12, $result->total());
    }

    #[Test]
    public function it_paginates_with_the_given_per_page()
    {
        Certificate::factory()->count(5)->create();

        $result = $this->repository->getCertificates(CertificateRepositoryDTO::fromArray(['perPage' => 2]));

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(2, $result->items());
        $this->assertSame(3, $result->lastPage());
    }

    #[Test]
    public function it_returns_everything_when_per_page_is_all()
    {
        Certificate::factory()->count(12)->create();

        $result = $this->repository->getCertificates($this->listDto());

        $this->assertNotInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(12, $result);
    }

    // ------------------------------------------------------------------
    // getCertificateById / getCertificateByHash
    // ------------------------------------------------------------------

    #[Test]
    public function it_gets_an_active_certificate_by_id()
    {
        $certificate = Certificate::factory()->create();

        $found = $this->repository->getCertificateById($certificate->id);

        $this->assertTrue($found->is($certificate));
        $this->assertFalse($found->trashed());
    }

    #[Test]
    public function it_gets_a_legacy_certificate_by_id()
    {
        $certificate = Certificate::factory()->legacy()->create();

        $found = $this->repository->getCertificateById($certificate->id);

        $this->assertTrue($found->is($certificate));
        $this->assertTrue($found->trashed());
    }

    #[Test]
    public function it_returns_the_requested_certificate_and_not_the_first_row()
    {
        // Regressão: findOrFail()->withTrashed()->first() devolvia sempre o primeiro registro da tabela.
        Certificate::factory()->create();
        $second = Certificate::factory()->create();

        $found = $this->repository->getCertificateById($second->id);

        $this->assertSame($second->id, $found->id);
    }

    #[Test]
    public function it_throws_model_not_found_for_an_unknown_id()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->repository->getCertificateById(999999);
    }

    #[Test]
    public function it_gets_a_certificate_by_hash_including_legacy()
    {
        $active = Certificate::factory()->create(['certificate_hash' => 'hash-active']);
        $legacy = Certificate::factory()->legacy()->create(['certificate_hash' => 'hash-legacy']);

        $this->assertTrue($this->repository->getCertificateByHash('hash-active')->is($active));
        $this->assertTrue($this->repository->getCertificateByHash('hash-legacy')->is($legacy));
    }

    // ------------------------------------------------------------------
    // create / update / delete
    // ------------------------------------------------------------------

    #[Test]
    public function it_creates_a_certificate_with_a_generated_unique_hash()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $a = $this->repository->create(CertificateRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'due_date' => '2027-01-01 00:00:00',
        ]));
        $b = $this->repository->create(CertificateRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'course_id' => $course->id,
        ]));

        $this->assertInstanceOf(Certificate::class, $a);
        $this->assertSame($user->id, $a->user_id);
        $this->assertSame($course->id, $a->course_id);
        $this->assertSame('2027-01-01 00:00:00', $a->due_date->format('Y-m-d H:i:s'));
        $this->assertNotEmpty($a->certificate_hash);
        $this->assertNotSame($a->certificate_hash, $b->certificate_hash);
        $this->assertNull($b->due_date);
        $this->assertDatabaseHas('certificates', ['id' => $a->id, 'certificate_hash' => $a->certificate_hash]);
    }

    #[Test]
    public function it_does_not_let_the_dto_override_the_generated_hash()
    {
        $dto = CertificateRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
        ]);

        $certificate = $this->repository->create($dto);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $certificate->certificate_hash);
    }

    #[Test]
    public function it_updates_the_due_date()
    {
        $certificate = Certificate::factory()->create();

        $updated = $this->repository->update(
            CertificateRepositoryDTO::fromArray(['due_date' => '2028-02-02 12:00:00']),
            $certificate
        );

        $this->assertSame('2028-02-02 12:00:00', $updated->due_date->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('certificates', ['id' => $certificate->id, 'due_date' => '2028-02-02 12:00:00']);
    }

    #[Test]
    public function it_keeps_the_current_values_when_the_dto_fields_are_null()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $certificate = Certificate::factory()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'due_date' => '2027-07-07 07:07:07',
        ]);

        $updated = $this->repository->update(CertificateRepositoryDTO::fromArray([]), $certificate);

        $this->assertSame($user->id, $updated->user_id);
        $this->assertSame($course->id, $updated->course_id);
        $this->assertSame('2027-07-07 07:07:07', $updated->due_date->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function it_soft_deletes_a_certificate()
    {
        $certificate = Certificate::factory()->create();

        $this->repository->delete($certificate);

        $this->assertSoftDeleted('certificates', ['id' => $certificate->id]);
        $this->assertSame(0, Certificate::count());
        $this->assertSame(1, Certificate::withTrashed()->count());
    }

    // ------------------------------------------------------------------
    // Schema: coluna gerada is_active + índice único
    // ------------------------------------------------------------------

    #[Test]
    public function it_exposes_is_active_as_one_for_active_and_null_for_legacy()
    {
        $active = Certificate::factory()->create();
        $legacy = Certificate::factory()->legacy()->create();

        $this->assertSame(1, (int) DB::table('certificates')->where('id', $active->id)->value('is_active'));
        $this->assertNull(DB::table('certificates')->where('id', $legacy->id)->value('is_active'));
    }

    #[Test]
    public function it_blocks_two_active_certificates_for_the_same_user_and_course()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Certificate::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->expectException(QueryException::class);

        Certificate::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
    }

    #[Test]
    public function it_allows_a_new_active_certificate_when_the_previous_one_is_legacy()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Certificate::factory()->legacy()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $renewed = Certificate::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->assertNotNull($renewed->id);
        $this->assertSame(1, Certificate::count());
        $this->assertSame(2, Certificate::withTrashed()->count());
    }

    #[Test]
    public function it_has_a_unique_certificate_hash()
    {
        Certificate::factory()->create(['certificate_hash' => 'same-hash']);

        $this->expectException(QueryException::class);

        Certificate::factory()->create(['certificate_hash' => 'same-hash']);
    }

    #[Test]
    public function it_no_longer_stores_the_certificate_hash_on_user_has_courses()
    {
        $this->assertFalse(Schema::hasColumn('user_has_courses', 'certificate_hash'));
        $this->assertTrue(Schema::hasColumn('certificates', 'certificate_hash'));
    }

    #[Test]
    public function it_has_the_certificate_validity_column_on_courses()
    {
        $this->assertTrue(Schema::hasColumn('courses', 'certificate_validity_months'));
    }
}
