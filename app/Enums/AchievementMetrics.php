<?php

namespace App\Enums;

enum AchievementMetrics: string
{
    case COURSES_COMPLETED = 'courses_completed';
    case TRAILS_COMPLETED = 'trails_completed';
    case TRAININGS_COMPLETED = 'trainings_completed';
    case EXAMS_PASSED = 'exams_passed';
    case EXAM_MIN_SCORE = 'exams_min_score';
    case VIDEO_ACTIVE_DAYS = 'video_active_days';

    /**
     * Coluna do critério que restringe a métrica a um item específico.
     * Null quando a métrica não aceita item.
     */
    public function itemColumn(): ?string{
        return match ($this) {
            self::COURSES_COMPLETED => 'course_id',
            self::TRAILS_COMPLETED => 'trail_id',
            self::TRAININGS_COMPLETED => 'training_id',
            self::EXAMS_PASSED => 'exam_id',
            self::EXAM_MIN_SCORE, self::VIDEO_ACTIVE_DAYS => null,
        };
    }

    /**
     * Atributo de cada registro contabilizado que identifica o item:
     * em exams_passed os registros são tentativas, nas demais o próprio item.
     */
    public function recordItemKey(): string{
        return $this === self::EXAMS_PASSED ? 'exam_id' : 'id';
    }

    public static function toArray(): array{
        return [
            self::COURSES_COMPLETED->value,
            self::TRAILS_COMPLETED->value,
            self::TRAININGS_COMPLETED->value,
            self::EXAMS_PASSED->value,
            self::EXAM_MIN_SCORE->value,
            self::VIDEO_ACTIVE_DAYS->value,
        ];
    }
}
