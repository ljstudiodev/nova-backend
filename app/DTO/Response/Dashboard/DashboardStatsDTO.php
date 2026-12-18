<?php

namespace App\DTO\Response\Dashboard;

readonly class DashboardStatsDTO
{
    public function __construct(
        public int $total_users,
        public int $total_students,
        public int $total_trainers,
        public int $total_managers,
        public int $total_courses,
        public int $total_nodes,
        public int $total_lessons,
        public float $average_lessons_per_course,
        public int $total_enrollments,
        public float $completion_rate,
        public int $total_tenants,
        public int $total_exams,
        public int $total_exam_attempts,
        public float $exam_pass_rate,
    ) {}

    public static function fromQuery(object $data): self
    {
        return new self(
            total_users: $data->total_users ?? 0,
            total_students: $data->total_students ?? 0,
            total_trainers: $data->total_trainers ?? 0,
            total_managers: $data->total_managers ?? 0,
            total_courses: $data->total_courses ?? 0,
            total_nodes: $data->total_nodes ?? 0,
            total_lessons: $data->total_lessons ?? 0,
            average_lessons_per_course: $data->average_lessons_per_course ?? 0.0,
            total_enrollments: $data->total_enrollments ?? 0,
            completion_rate: $data->completion_rate ?? 0.0,
            total_tenants: $data->total_tenants ?? 0,
            total_exams: $data->total_exams ?? 0,
            total_exam_attempts: $data->total_exam_attempts ?? 0,
            exam_pass_rate: $data->exam_pass_rate ?? 0.0,
        );
    }
}
