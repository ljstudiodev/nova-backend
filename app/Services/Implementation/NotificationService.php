<?php

namespace App\Services\Implementation;

use App\DTO\Service\NotificationServiceDTO;
use App\Services\Contracts\NotificationServiceInterface;
use App\Validators\NotificationValidator;

class NotificationService implements NotificationServiceInterface
{
    private NotificationValidator $validator;
    public function __construct(NotificationValidator $validator){
        $this->validator = $validator;
    }

    public function send(NotificationServiceDTO $dto)
    {
        $this->validator->validate($dto);
        $dto->actionClass->execute($dto);
    }
}
