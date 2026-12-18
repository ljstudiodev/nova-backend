<?php

namespace App\Actions\Contracts;

use App\DTO\Service\NotificationServiceDTO;

interface NotificationActionInterface
{
    public function execute(NotificationServiceDTO $dto): void;
}
