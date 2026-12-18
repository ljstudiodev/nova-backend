<?php

namespace App\DTO\Service\Preference;

readonly class PreferenceBatchServiceDTO
{
    public function __construct(
        public int $user_id,
        public array $training_types,
        public array $entity_ids,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'],
            training_types: $data['training_types'] ?? [],
            entity_ids: $data['entity_ids'] ?? [],
        );
    }

    public function toArray(): array{
        return [
            'user_id' => $this->user_id,
            'training_types' => $this->training_types,
            'entity_ids' => $this->entity_ids,
        ];
    }
}
