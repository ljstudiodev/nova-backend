<?php

namespace App\Services\Contracts;

use App\DTO\Service\NotificationServiceDTO;

interface NotificationServiceInterface
{
   public function send(NotificationServiceDTO $dto);
}
