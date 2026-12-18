<?php

namespace DTO\Response\Dashboard;

use App\DTO\Response\Dashboard\DashboardStatsDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardStatsDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_query_with_all_fields()
    {
        $data = (object)[
            'total_users' => 100,
            'total_students' => 80,
            'total_trainers' => 15,
            'total_managers' => 5,
            'total_courses' => 50,
            'total_nodes' => 200,
            'total_lessons' => 500,
            'average_lessons_per_course' => 10.0,
            'total_enrollments' => 300,
            'completion_rate' => 75.5,
            'total_tenants' => 10,
            'total_exams' => 25,
            'total_exam_attempts' => 150,
            'exam_pass_rate' => 80.0
        ];

        $dto = DashboardStatsDTO::fromQuery($data);

        $this->assertEquals($data->total_users, $dto->total_users);
        $this->assertEquals($data->total_students, $dto->total_students);
        $this->assertEquals($data->total_trainers, $dto->total_trainers);
        $this->assertEquals($data->total_managers, $dto->total_managers);
        $this->assertEquals($data->total_courses, $dto->total_courses);
        $this->assertEquals($data->total_nodes, $dto->total_nodes);
        $this->assertEquals($data->total_lessons, $dto->total_lessons);
        $this->assertEquals($data->average_lessons_per_course, $dto->average_lessons_per_course);
        $this->assertEquals($data->total_enrollments, $dto->total_enrollments);
        $this->assertEquals($data->completion_rate, $dto->completion_rate);
        $this->assertEquals($data->total_tenants, $dto->total_tenants);
        $this->assertEquals($data->total_exams, $dto->total_exams);
        $this->assertEquals($data->total_exam_attempts, $dto->total_exam_attempts);
        $this->assertEquals($data->exam_pass_rate, $dto->exam_pass_rate);
    }

    #[Test]
    public function it_creates_dto_from_query_with_default_values()
    {
        $data = (object)[];

        $dto = DashboardStatsDTO::fromQuery($data);

        $this->assertEquals(0, $dto->total_users);
        $this->assertEquals(0, $dto->total_students);
        $this->assertEquals(0, $dto->total_trainers);
        $this->assertEquals(0, $dto->total_managers);
        $this->assertEquals(0, $dto->total_courses);
        $this->assertEquals(0, $dto->total_nodes);
        $this->assertEquals(0, $dto->total_lessons);
        $this->assertEquals(0.0, $dto->average_lessons_per_course);
        $this->assertEquals(0, $dto->total_enrollments);
        $this->assertEquals(0.0, $dto->completion_rate);
        $this->assertEquals(0, $dto->total_tenants);
        $this->assertEquals(0, $dto->total_exams);
        $this->assertEquals(0, $dto->total_exam_attempts);
        $this->assertEquals(0.0, $dto->exam_pass_rate);
    }
}
