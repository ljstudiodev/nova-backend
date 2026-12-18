<?php

namespace App\Actions\Implementation\NotificationActions;

use App\Actions\Contracts\NotificationActionInterface;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Notifications\NfseIssuedNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;

class NfseIssuedAction implements NotificationActionInterface
{
    private NfseNotificationValidator $validator;
    public function __construct(NfseNotificationValidator $validator){
        $this->validator = $validator;
    }

    public function execute(\App\DTO\Service\NotificationServiceDTO $dto): void {
        $this->validator->validate($dto, NfseWebhookValidators::ISSUED);
        Notification::send($dto->userNotifiable, new NfseIssuedNotification($dto));
    }
}
