<?php

namespace App\DTO\Service;

use App\Actions\Contracts\NotificationActionInterface;
use App\Models\User;

readonly class NotificationServiceDTO
{
    public function __construct(
        public array|User                   $userNotifiable,
        public array                        $channels,
        public NotificationActionInterface  $actionClass,
        public ?array                       $content
    ){}

    public static function fromArray(array $data): self{
        return new self(
            userNotifiable: $data['userNotifiable'] ?? null,
            channels: $data['channels'],
            actionClass: $data['actionClass'] ?? null,
            content: $data['content'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'userNotifiable' => $this->userNotifiable,
            'channels' => $this->channels,
            'actionClass' => $this->actionClass,
            'content' => $this->content
        ];
    }
}
