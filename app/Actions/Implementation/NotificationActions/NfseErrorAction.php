<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Notifications\NfseErrorNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;

class NfseErrorAction implements NotificationActionInterface
{
    private NfseNotificationValidator $validator;
    public function __construct(NfseNotificationValidator $validator){
        $this->validator = $validator;
    }

    public function execute(\App\DTO\Service\NotificationServiceDTO $dto): void {
        $this->validator->validate($dto, NfseWebhookValidators::ERROR);
        Notification::send($dto->userNotifiable, new NfseErrorNotification($dto));
    }
}
