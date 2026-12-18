<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Notifications\LoginNewDeviceNotification;
use App\Validators\Actions\LoginNewDeviceValidator;
use Illuminate\Support\Facades\Notification;

class LoginNewDeviceAction implements NotificationActionInterface
{
    private LoginNewDeviceValidator $validator;

    public function __construct(LoginNewDeviceValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NotificationServiceDTO $dto): void
    {
        $this->validator->validate($dto->content);
        Notification::send($dto->userNotifiable, new LoginNewDeviceNotification($dto));
    }
}
