<?php

namespace App\DTO\Repository\Exam;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use App\Enums\QuestionTypes;

readonly class ExamQuestionRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public int|array|null $exam_id,
        public ?string $question,
        public ?QuestionTypes $question_type,
        public ?array $options,
        public int|array|null $correct_answer,
        public int|array|null $score,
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
            question_type : $data['question_type'] ?? null,
            options : $data['options'] ?? null,
            correct_answer : $data['correct_answer'] ?? null,
            score : $data['score'] ?? null,
            perPage : $data['perPage'] ?? null,
            orderColumn : $data['orderColumn'] ?? null,
            orderDirection : $data['orderDirection'] ?? null,
            created_at : $data['created_at'] ?? null,
            updated_at : $data['updated_at'] ?? null,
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
            'score' => $this->score
        ];
    }
}
