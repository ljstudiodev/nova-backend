<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Notifications\NewsletterPublishedNotification;
use App\Validators\Actions\NewsletterPublishedValidator;
use Illuminate\Support\Facades\Notification;

class NewsletterPublishedAction implements NotificationActionInterface
{
    private NewsletterPublishedValidator $validator;
    public function __construct(NewsletterPublishedValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NotificationServiceDTO $dto): void
    {
        $this->validator->validate($dto->content);
        Notification::send($dto->userNotifiable, new NewsletterPublishedNotification($dto));
    }
}
