<?php

namespace Tests\Unit\Console;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * O agendamento (certificate:expire) e os listeners em fila só funcionam se o container
 * realmente sobe o scheduler e o worker.
 */
class SupervisorConfigTest extends TestCase
{
    private string $config;

    protected function setUp(): void
    {
        parent::setUp();
        $this->config = file_get_contents(base_path('.docker/supervisord.conf'));
    }

    private function program(string $name): string
    {
        $this->assertMatchesRegularExpression('/^\[program:' . preg_quote($name, '/') . '\]/m', $this->config, "Programa $name ausente");
        preg_match('/\[program:' . preg_quote($name, '/') . '\](.*?)(?=^\[|\z)/ms', $this->config, $matches);

        return $matches[1];
    }

    #[Test]
    public function the_scheduler_runs_in_the_container()
    {
        $program = $this->program('laravel-scheduler');

        $this->assertStringContainsString('artisan schedule:work', $program);
        $this->assertStringContainsString('autostart=true', $program);
        $this->assertStringContainsString('autorestart=true', $program);
        $this->assertStringContainsString('user=www-data', $program);
    }

    #[Test]
    public function the_queue_worker_runs_in_the_container_on_the_redis_connection()
    {
        $program = $this->program('laravel-worker');

        $this->assertStringContainsString('artisan queue:work redis', $program);
        $this->assertStringContainsString('autorestart=true', $program);
    }

    #[Test]
    public function the_scheduler_and_the_worker_log_to_the_application_storage()
    {
        $this->assertStringContainsString('storage/logs/scheduler.log', $this->program('laravel-scheduler'));
        $this->assertStringContainsString('storage/logs/worker.log', $this->program('laravel-worker'));
    }
}
