<?php

namespace App\Listeners;

use App\DTO\Service\NewsletterServiceDTO;
use App\Events\CourseCreatedEvent;
use App\Services\Contracts\NewsletterServiceInterface;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

class CourseCreatedNewsletterListener implements ShouldQueue, ShouldHandleEventsAfterCommit
{
    private NewsletterServiceInterface $newsletterService;
    public function __construct(NewsletterServiceInterface $newsletterService)
    {
        $this->newsletterService = $newsletterService;
    }

    /**
     * Cria a newsletter como rascunho: o curso nasce inativo, então quem publica é o usuário.
     */
    public function handle(CourseCreatedEvent $event): void
    {
        $course = $event->course;

        $this->newsletterService->create(NewsletterServiceDTO::fromArray([
            'user_id' => $course->created_by,
            // title é string(255); o limit conta o "..." à parte.
            'title' => Str::limit("Novo curso: {$course->name}", 252),
            'content' => "O curso {$course->name} acaba de ser criado.",
            'is_active' => false,
        ]));
    }
}
