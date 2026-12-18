<?php

namespace App\DTO\Response\Dashboard;

readonly class MostCompletedCourseDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public int $completions,
    ) {}

    public static function fromQuery(object $data): self
    {
        return new self(
            id: $data->id,
            name: $data->name,
            completions: $data->completions,
        );
    }
}
