<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Notifications\NfseCanceledNotification;
use App\Notifications\NfseIssuedNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;

class NfseCanceledAction implements NotificationActionInterface
{
    private NfseNotificationValidator $validator;
    public function __construct(NfseNotificationValidator $validator){
        $this->validator = $validator;
    }

    public function execute(\App\DTO\Service\NotificationServiceDTO $dto): void {
        $this->validator->validate($dto, NfseWebhookValidators::CANCELED);
        Notification::send($dto->userNotifiable, new NfseCanceledNotification($dto));
    }
}
