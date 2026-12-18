<?php

namespace App\DTO\Service\Azure;

use App\Actions\Contracts\AzureBlobSasUrlGeneratorActionInterface;
use App\Enums\AzureBlobSignedPermissions;

readonly class AzureSasGeneratorServiceDTO
{
    public function __construct(
        public ?int                                     $quantity,
        public ?string                                  $mime,
        public ?string                                  $extension,
        public ?int                                     $size,
        public string                                   $origin,
        public int                                      $origin_id,
        public ?string                                  $origin_children,
        public string                                   $input_alias,
        public string                                   $sas_permission,
        public ?int                                     $iteration,
        public string                                   $generator_action
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            quantity: $data['quantity'] ?? null,
            mime: $data['mime'] ?? null,
            extension: $data['extension'] ?? null,
            size: $data['size'] ?? null,
            origin: $data['origin'],
            origin_id: $data['origin_id'],
            origin_children: $data['origin_children'] ?? null,
            input_alias: $data['input_alias'],
            sas_permission: $data['sas_permission'],
            iteration: $data['iteration'] ?? null,
            generator_action: $data['generator_action'],
        );
    }

    public function toArray(): array{
        return [
            'quantity' => $this->quantity,
            'mime' => $this->mime,
            'extension' => $this->extension,
            'size' => $this->size,
            'origin' => $this->origin,
            'origin_id' => $this->origin_id,
            'origin_children' => $this->origin_children,
            'input_alias' => $this->input_alias,
            'sas_permission' => $this->sas_permission,
            'iteration' => $this->iteration,
            'generator_action' => $this->generator_action,
        ];
    }
}
