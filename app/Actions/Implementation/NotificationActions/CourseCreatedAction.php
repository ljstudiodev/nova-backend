<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Notifications\CourseCreatedNotification;
use App\Validators\Actions\CourseCreatedValidator;
use Illuminate\Support\Facades\Notification;

class CourseCreatedAction implements NotificationActionInterface
{
    private CourseCreatedValidator $validator;
    public function __construct(CourseCreatedValidator $validator)
    {
        $this->validator = $validator;
    }

    public function execute(NotificationServiceDTO $dto): void
    {
        $this->validator->validate($dto->content);
        Notification::send($dto->userNotifiable, new CourseCreatedNotification($dto));
    }
}
