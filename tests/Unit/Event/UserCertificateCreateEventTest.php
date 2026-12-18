<?php

namespace Event;

use App\Events\UserCertificateCreateEvent;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCertificateCreateEventTest extends TestCase
{
    #[Test]
    public function it_sets_the_user_id_and_the_course_ids_from_the_given_data()
    {
        $event = new UserCertificateCreateEvent([
            'user_id' => 7,
            'course_ids' => [1, 2, 3],
        ]);

        $this->assertSame(7, $event->user_id);
        $this->assertSame([1, 2, 3], $event->course_ids);
    }

    #[Test]
    public function it_carries_only_ids_and_not_the_user_model()
    {
        // Com listener em fila o evento é serializado: carregar ids evita reidratar um model desatualizado.
        $event = new UserCertificateCreateEvent(['user_id' => 7, 'course_ids' => [1]]);

        $this->assertIsInt($event->user_id);
        $this->assertIsArray($event->course_ids);
        $this->assertFalse(property_exists($event, 'user'));
    }

    #[Test]
    public function it_can_be_dispatched_with_the_static_helper()
    {
        \Illuminate\Support\Facades\Event::fake([UserCertificateCreateEvent::class]);

        UserCertificateCreateEvent::dispatch(['user_id' => 7, 'course_ids' => [1, 2]]);

        \Illuminate\Support\Facades\Event::assertDispatched(
            UserCertificateCreateEvent::class,
            fn (UserCertificateCreateEvent $e) => $e->user_id === 7 && $e->course_ids === [1, 2]
        );
    }
}
