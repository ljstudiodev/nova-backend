<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Notifications\PurchaseNotification;
use App\Validators\Actions\PurchaseValidator;
use Illuminate\Support\Facades\Notification;

class PurchaseAction implements NotificationActionInterface
{
    private PurchaseValidator $validator;
    public function __construct(PurchaseValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NotificationServiceDTO $dto): void
    {
        $this->validator->validate($dto->content);
        Notification::send($dto->userNotifiable, new PurchaseNotification($dto));
    }
}
