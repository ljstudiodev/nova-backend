<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Notifications\AccountActivationNotification;
use App\Validators\Actions\AccountActivationValidator;
use Illuminate\Support\Facades\Notification;

class AccountActivationAction implements NotificationActionInterface
{
    private AccountActivationValidator $validator;

    public function __construct(AccountActivationValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NotificationServiceDTO $dto): void
    {
        $this->validator->validate($dto->content);
        Notification::send($dto->userNotifiable, new AccountActivationNotification($dto));
    }
}
