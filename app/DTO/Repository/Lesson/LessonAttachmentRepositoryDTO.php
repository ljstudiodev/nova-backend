<?php

namespace App\DTO\Repository\Lesson;

readonly class LessonAttachmentRepositoryDTO
{
    public function __construct(
        public ?string $name,
        public ?string $file_path,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            file_path: $data['file_path'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'file_path' => $this->file_path,
        ];
    }
}
