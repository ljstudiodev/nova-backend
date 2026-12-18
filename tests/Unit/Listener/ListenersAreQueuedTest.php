<?php

namespace Tests\Unit\Listener;

use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListenersAreQueuedTest extends TestCase
{
    public static function listeners(): array
    {
        $cases = [];
        foreach (glob(dirname(__DIR__, 3) . '/app/Listeners/*.php') as $file) {
            $class = 'App\\Listeners\\' . basename($file, '.php');
            $cases[class_basename($class)] = [$class];
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('listeners')]
    public function every_listener_runs_in_the_background(string $class)
    {
        $this->assertTrue(
            is_subclass_of($class, ShouldQueue::class),
            "$class deveria implementar ShouldQueue para rodar em background."
        );
    }

    #[Test]
    public function the_listeners_directory_is_not_empty()
    {
        $this->assertNotEmpty(self::listeners());
    }
}
