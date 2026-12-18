<?php

namespace Tests\Unit\Console;

use App\Actions\Contracts\ExpireCertificatesActionInterface;
use App\Models\Certificate;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateExpireConsoleTest extends TestCase
{
    #[Test]
    public function the_command_is_registered()
    {
        $this->assertArrayHasKey('certificate:expire', $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->all());
    }

    #[Test]
    public function it_exits_successfully_and_reports_when_nothing_failed()
    {
        $action = Mockery::mock(ExpireCertificatesActionInterface::class);
        $action->shouldReceive('execute')->once()->andReturn(0);
        $this->app->instance(ExpireCertificatesActionInterface::class, $action);

        $this->artisan('certificate:expire')
            ->expectsOutputToContain('Expired certificates')
            ->assertExitCode(0);
    }

    #[Test]
    public function it_exits_with_failure_and_reports_the_count_when_some_expirations_failed()
    {
        $action = Mockery::mock(ExpireCertificatesActionInterface::class);
        $action->shouldReceive('execute')->once()->andReturn(2);
        $this->app->instance(ExpireCertificatesActionInterface::class, $action);

        $this->artisan('certificate:expire')
            ->expectsOutputToContain('2')
            ->assertExitCode(1);
    }

    #[Test]
    public function it_does_not_print_the_success_message_when_there_are_failures()
    {
        $action = Mockery::mock(ExpireCertificatesActionInterface::class);
        $action->shouldReceive('execute')->once()->andReturn(1);
        $this->app->instance(ExpireCertificatesActionInterface::class, $action);

        $this->artisan('certificate:expire')
            ->doesntExpectOutput('Expired certificates')
            ->assertExitCode(1);
    }

    #[Test]
    public function it_really_expires_certificates_end_to_end()
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 2, 12, 0, 0));
        $expired = Certificate::factory()->dueAt(now()->subDay())->create();
        $valid = Certificate::factory()->dueAt(now()->addDays(5))->create();
        $noExpiry = Certificate::factory()->create();

        $this->artisan('certificate:expire')->assertExitCode(0);

        $this->assertSoftDeleted('certificates', ['id' => $expired->id]);
        $this->assertNotSoftDeleted('certificates', ['id' => $valid->id]);
        $this->assertNotSoftDeleted('certificates', ['id' => $noExpiry->id]);
        Carbon::setTestNow();
    }

    #[Test]
    public function it_is_scheduled_daily_at_two_in_sao_paulo_without_overlapping()
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains($event->command, 'certificate:expire'));

        $this->assertCount(1, $events);

        /** @var Event $event */
        $event = $events->first();
        $this->assertSame('0 2 * * *', $event->expression);
        $this->assertSame('America/Sao_Paulo', (string) $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
    }
}
