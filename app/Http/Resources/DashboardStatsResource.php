<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardStatsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_users' => $this->total_users,
            'total_students' => $this->total_students,
            'total_trainers' => $this->total_trainers,
            'total_managers' => $this->total_managers,
            'total_courses' => $this->total_courses,
            'total_nodes' => $this->total_nodes,
            'total_lessons' => $this->total_lessons,
            'average_lessons_per_course' => $this->average_lessons_per_course,
            'total_enrollments' => $this->total_enrollments,
            'completion_rate' => $this->completion_rate,
            'total_tenants' => $this->total_tenants,
            'total_exams' => $this->total_exams,
            'total_exam_attempts' => $this->total_exam_attempts,
            'exam_pass_rate' => $this->exam_pass_rate,
        ];
    }
}
