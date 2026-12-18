<?php

namespace App\Events;

use App\DTO\Service\NotificationServiceDTO;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public NotificationServiceDTO $dto;

    /**
     * Create a new event instance.
     */
    public function __construct(array $notificationData)
    {
        $this->dto = NotificationServiceDTO::fromArray($notificationData);
    }
}
