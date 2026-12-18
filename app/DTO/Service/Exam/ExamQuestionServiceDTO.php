<?php

namespace App\DTO\Service\Exam;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use App\Enums\QuestionTypes;
use Carbon\Carbon;

readonly class ExamQuestionServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public int|array|string|null $exam_id,
        public ?string $question,
        public ?QuestionTypes $question_type,
        public ?array $options,
        public int|array|null $correct_answer,
        public ?int $score,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data){
        return new self(
            exam_id: $data['exam_id'] ?? null,
            question : $data['question'] ?? null,
            question_type : isset($data['question_type']) ? QuestionTypes::tryFrom($data['question_type']) : null,
            options : $data['options'] ?? null,
            correct_answer : $data['correct_answer'] ?? null,
            score : $data['score'] ?? null,
            perPage : $data['perPage'] ?? null,
            orderColumn : $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'exam_id' => $this->exam_id,
            'question' => $this->question,
            'question_type' => $this->question_type,
            'options' => $this->options,
            'correct_answer' => $this->correct_answer,
            'score' => $this->score,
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
