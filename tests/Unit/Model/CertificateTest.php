<?php

namespace Tests\Unit\Model;

use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Models\UserCoursePivot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    #[Test]
    public function it_uses_the_certificates_table_and_soft_deletes()
    {
        $this->assertSame('certificates', (new Certificate())->getTable());
        $this->assertContains(SoftDeletes::class, class_uses_recursive(Certificate::class));
    }

    #[Test]
    public function it_only_mass_assigns_the_expected_columns()
    {
        $this->assertEqualsCanonicalizing(
            ['user_id', 'course_id', 'due_date', 'certificate_hash'],
            (new Certificate())->getFillable()
        );
        $this->assertNotContains('is_active', (new Certificate())->getFillable(), 'is_active é uma coluna gerada');
    }

    #[Test]
    public function it_casts_the_dates()
    {
        $certificate = Certificate::factory()->create(['due_date' => '2027-01-01 10:00:00'])->fresh();

        $this->assertInstanceOf(Carbon::class, $certificate->due_date);
        $this->assertInstanceOf(Carbon::class, $certificate->created_at);
        $this->assertInstanceOf(Carbon::class, $certificate->updated_at);
    }

    #[Test]
    public function it_belongs_to_a_user_and_a_course()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $certificate = Certificate::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->assertTrue($certificate->user->is($user));
        $this->assertTrue($certificate->course->is($course));
    }

    #[Test]
    public function the_course_relation_still_resolves_a_soft_deleted_course()
    {
        $course = Course::factory()->create();
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);
        $course->delete();

        $fresh = Certificate::find($certificate->id);

        $this->assertNotNull($fresh->course);
        $this->assertTrue($fresh->course->is($course));
        $this->assertTrue($fresh->course->trashed());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $fresh->course());
    }

    #[Test]
    public function the_factory_builds_an_active_certificate_without_expiry_by_default()
    {
        $certificate = Certificate::factory()->create();

        $this->assertNotEmpty($certificate->certificate_hash);
        $this->assertNull($certificate->due_date);
        $this->assertFalse($certificate->trashed());
    }

    #[Test]
    public function the_factory_states_build_expiring_and_legacy_certificates()
    {
        $expiring = Certificate::factory()->dueAt('2030-01-01 00:00:00')->create();
        $legacy = Certificate::factory()->legacy()->create();

        $this->assertSame('2030-01-01', $expiring->due_date->format('Y-m-d'));
        $this->assertTrue(Certificate::withTrashed()->find($legacy->id)->trashed());
    }

    #[Test]
    public function the_default_scope_hides_legacy_certificates()
    {
        $active = Certificate::factory()->create();
        Certificate::factory()->legacy()->create();

        $this->assertSame([$active->id], Certificate::pluck('id')->all());
        $this->assertSame(2, Certificate::withTrashed()->count());
        $this->assertSame(1, Certificate::onlyTrashed()->count());
    }

    #[Test]
    public function the_certificate_hash_is_no_longer_a_user_has_courses_attribute()
    {
        $this->assertNotContains('certificate_hash', (new UserCoursePivot())->getFillable());
    }

    #[Test]
    public function the_resource_exposes_the_hash_the_dates_and_the_legacy_marker()
    {
        $active = Certificate::factory()->dueAt('2030-01-01 00:00:00')->create();
        $legacy = Certificate::factory()->legacy()->create();
        $request = Request::create('/');

        $activeArray = (new CertificateResource($active->load(['user', 'course'])))->toArray($request);
        $legacyArray = (new CertificateResource(Certificate::withTrashed()->with(['user', 'course'])->find($legacy->id)))->toArray($request);

        $this->assertSame(
            ['id', 'certificate_hash', 'user', 'course', 'due_date', 'created_at', 'updated_at', 'deleted_at'],
            array_keys($activeArray)
        );
        $this->assertSame($active->certificate_hash, $activeArray['certificate_hash']);
        $this->assertNull($activeArray['deleted_at']);
        $this->assertNotNull($legacyArray['deleted_at']);
    }

    #[Test]
    public function the_resource_uses_updated_at_and_not_the_old_typo()
    {
        $array = (new CertificateResource(Certificate::factory()->create()->load(['user', 'course'])))->toArray(Request::create('/'));

        $this->assertArrayHasKey('updated_at', $array);
        $this->assertArrayNotHasKey('update_at', $array);
    }
}
