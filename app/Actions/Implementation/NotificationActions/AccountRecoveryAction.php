<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Notifications\AccountRecoveryNotification;
use App\Validators\Actions\AccountRecoveryValidator;
use Illuminate\Support\Facades\Notification;

class AccountRecoveryAction implements NotificationActionInterface
{
    private AccountRecoveryValidator $validator;

    public function __construct(AccountRecoveryValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NotificationServiceDTO $dto): void
    {
        $this->validator->validate($dto->content);
        Notification::send($dto->userNotifiable, new AccountRecoveryNotification($dto));
    }
}
