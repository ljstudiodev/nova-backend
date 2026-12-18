<?php

namespace App\DTO\Service\Exam;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class ExamAttemptServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public int|array|null $user_id,
        public int|array|null $exam_id,
        public int|array|null $attempt_number,
        public int|array|null $score,
        public ?bool $passed,
        public ?array $answers,
        public string|array|null $started_at,
        public string|array|null $completed_at,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'] ?? null,
            exam_id: $data['exam_id'] ?? null,
            attempt_number: $data['attempt_number'] ?? null,
            score: $data['score'] ?? null,
            passed: $data['passed'] ?? null,
            answers: isset($data['answers']) ? json_decode($data['answers'], true) : null,
            started_at: $data['started_at'] ?? null,
            completed_at: $data['completed_at'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'user_id' => $this->user_id,
            'exam_id' => $this->exam_id,
            'attempt_number' => $this->attempt_number,
            'score' => $this->score,
            'passed' => $this->passed,
            'answers' => $this->answers,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
