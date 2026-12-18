<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Notifications\NfseDocReadyNotification;
use App\Notifications\NfseIssuedNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;

class NfseDocReadyAction implements NotificationActionInterface
{
    private NfseNotificationValidator $validator;
    public function __construct(NfseNotificationValidator $validator){
        $this->validator = $validator;
    }

    public function execute(\App\DTO\Service\NotificationServiceDTO $dto): void {
        $this->validator->validate($dto, NfseWebhookValidators::DOC_READY);
        Notification::send($dto->userNotifiable, new NfseDocReadyNotification($dto));
    }
}
