<?php

namespace App\DTO\Service\Azure;

readonly class AzureBlobWebhookServiceDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public string $eventType,
        public string $subject,
        public string $contentType,
        public ?int $contentLength,
        public ?string $origin,
        public ?int $origin_id,
        public ?string $origin_children,
        public ?string $input_alias
    ){}

    public static function fromArray(array $data): self{
        return new self(
            eventType: $data['eventType'],
            subject: $data['subject'],
            contentType: $data['contentType'],
            contentLength: $data['contentLength'] ?? null,
            origin: $data['origin'] ?? null,
            origin_id: $data['origin_id'] ?? null,
            origin_children: $data['origin_children'] ?? null,
            input_alias: $data['input_alias'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'eventType' => $this->eventType,
            'subject' => $this->subject,
            'contentType' => $this->contentType,
            'contentLength' => $this->contentLength,
            'origin' => $this->origin,
            'origin_id' => $this->origin_id,
            'origin_children' => $this->origin_children,
            'input_alias' => $this->input_alias
        ];
    }
}
