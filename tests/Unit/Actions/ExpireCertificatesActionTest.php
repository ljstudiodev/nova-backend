<?php

namespace Tests\Unit\Actions;

use App\Actions\Contracts\ExpireCertificatesActionInterface;
use App\Actions\Implementation\ExpireCertificatesAction;
use App\Models\Certificate;
use App\Services\Contracts\CertificateServiceInterface;
use App\Services\Implementation\CertificateService;
use App\Validators\CertificateValidator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExpireCertificatesActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 10, 2, 12, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function it_resolves_the_interface_to_the_implementation()
    {
        $this->assertInstanceOf(ExpireCertificatesAction::class, app(ExpireCertificatesActionInterface::class));
    }

    #[Test]
    public function it_expires_certificates_whose_due_date_is_before_today()
    {
        $yesterday = Certificate::factory()->dueAt(now()->subDay())->create();
        $twoDaysAgo = Certificate::factory()->dueAt(now()->subDays(2))->create();

        $failed = app(ExpireCertificatesAction::class)->execute();

        $this->assertSame(0, $failed);
        $this->assertSoftDeleted('certificates', ['id' => $yesterday->id]);
        $this->assertSoftDeleted('certificates', ['id' => $twoDaysAgo->id]);
    }

    #[Test]
    public function it_keeps_a_certificate_that_is_due_later_today()
    {
        $dueToday = Certificate::factory()->dueAt(now()->endOfDay())->create();

        app(ExpireCertificatesAction::class)->execute();

        $this->assertNotSoftDeleted('certificates', ['id' => $dueToday->id]);
    }

    #[Test]
    public function it_keeps_future_certificates_and_the_ones_without_expiry()
    {
        $future = Certificate::factory()->dueAt(now()->addDays(10))->create();
        $noExpiry = Certificate::factory()->create(['due_date' => null]);

        app(ExpireCertificatesAction::class)->execute();

        $this->assertNotSoftDeleted('certificates', ['id' => $future->id]);
        $this->assertNotSoftDeleted('certificates', ['id' => $noExpiry->id]);
    }

    #[Test]
    public function it_does_not_touch_certificates_that_are_already_legacy()
    {
        $legacy = Certificate::factory()->dueAt(now()->subDays(40))->create();
        $legacy->forceFill(['deleted_at' => now()->subDays(30)])->saveQuietly();
        $originalDeletedAt = Certificate::withTrashed()->find($legacy->id)->deleted_at;

        $failed = app(ExpireCertificatesAction::class)->execute();

        $this->assertSame(0, $failed);
        $this->assertEquals($originalDeletedAt, Certificate::withTrashed()->find($legacy->id)->deleted_at);
    }

    #[Test]
    public function it_is_idempotent_when_run_twice()
    {
        $expired = Certificate::factory()->dueAt(now()->subDay())->create();

        $first = app(ExpireCertificatesAction::class)->execute();
        $deletedAt = Certificate::withTrashed()->find($expired->id)->deleted_at;
        $second = app(ExpireCertificatesAction::class)->execute();

        $this->assertSame(0, $first);
        $this->assertSame(0, $second);
        $this->assertEquals($deletedAt, Certificate::withTrashed()->find($expired->id)->deleted_at);
    }

    #[Test]
    public function it_returns_zero_when_there_is_nothing_to_expire()
    {
        $this->assertSame(0, app(ExpireCertificatesAction::class)->execute());
    }

    #[Test]
    public function it_frees_the_user_to_receive_a_renewed_certificate_after_expiring()
    {
        $expired = Certificate::factory()->dueAt(now()->subDay())->create();

        app(ExpireCertificatesAction::class)->execute();

        $renewed = Certificate::factory()->create([
            'user_id' => $expired->user_id,
            'course_id' => $expired->course_id,
        ]);
        $this->assertNotNull($renewed->id);
    }

    #[Test]
    public function it_keeps_going_and_reports_the_failures_when_one_delete_throws()
    {
        $failing = Certificate::factory()->dueAt(now()->subDays(3))->create();
        $ok = Certificate::factory()->dueAt(now()->subDays(2))->create();
        $alsoOk = Certificate::factory()->dueAt(now()->subDay())->create();

        $this->app->bind(CertificateServiceInterface::class, function ($app) use ($failing) {
            return new class($app->make(CertificateValidator::class), $app->make(\App\Repositories\Contracts\CertificateRepositoryInterface::class), $failing->id) extends CertificateService {
                public function __construct($validator, $repository, private int $failingId)
                {
                    parent::__construct($validator, $repository);
                }

                public function delete(int $id): void
                {
                    if ($id === $this->failingId) {
                        throw new \RuntimeException('simulated delete failure');
                    }
                    parent::delete($id);
                }
            };
        });

        $failed = app(ExpireCertificatesAction::class)->execute();

        $this->assertSame(1, $failed);
        $this->assertNotSoftDeleted('certificates', ['id' => $failing->id]);
        $this->assertSoftDeleted('certificates', ['id' => $ok->id]);
        $this->assertSoftDeleted('certificates', ['id' => $alsoOk->id]);
    }

    #[Test]
    public function it_persists_the_failure_in_api_exceptions_when_a_delete_throws()
    {
        Certificate::factory()->dueAt(now()->subDay())->create();

        $this->app->bind(CertificateServiceInterface::class, function ($app) {
            return new class($app->make(CertificateValidator::class), $app->make(\App\Repositories\Contracts\CertificateRepositoryInterface::class)) extends CertificateService {
                public function delete(int $id): void
                {
                    throw new \RuntimeException('simulated delete failure');
                }
            };
        });

        app(ExpireCertificatesAction::class)->execute();

        $this->assertSame(1, DB::table('api_exceptions')->where('message', 'simulated delete failure')->count());
    }
}
