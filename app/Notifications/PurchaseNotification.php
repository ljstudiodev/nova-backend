<?php

namespace App\Notifications;

use App\DTO\Service\NotificationServiceDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PurchaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private NotificationServiceDTO $dto;
    public function __construct(NotificationServiceDTO $dto)
    {
        $this->dto = $dto;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(): array
    {
        return $this->dto->channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmação de compra')
            ->view('notifications.purchase', $this->toArray())
            ->attachData($this->dto->content['danfe_binary'], 'danfe.pdf', [
                'mime' => 'application/pdf',
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'action_url' => $this->dto->content['action_url'],
            'purchase_value' => $this->dto->content['purchase_value'],
        ];
    }
}
