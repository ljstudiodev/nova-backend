<?php

namespace App\DTO\Repository;

use Illuminate\Database\Eloquent\Model;

readonly class AzureBlobWebhookRepositoryDTO
{
    public function __construct(
        public Model $model,
        public string $model_column,
        public int $model_id,
        public ?string $blob_path
    ){}

    public static function fromArray(array $data): self{
        return new self(
            model: $data['model'],
            model_column: $data['model_column'],
            model_id: $data['model_id'],
            blob_path: $data['blob_path']
        );
    }
}
