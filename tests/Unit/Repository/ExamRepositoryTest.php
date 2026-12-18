<?php

namespace Repository;

use App\DTO\Repository\Exam\ExamRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Node;
use App\Models\User;
use App\Repositories\Implementation\Exam\ExamRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamRepositoryTest extends TestCase
{
    private ExamRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(ExamRepository::class);
    }

    #[Test]
    public function it_creates_exam()
    {
        $dto = ExamRepositoryDTO::fromArray([
            'name' => 'new exam',
            'description' => 'new description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'duration_minutes' => 60,
            'passing_score' => 6.5,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $exam = $this->repository->create($dto);

        $this->assertInstanceOf(Exam::class, $exam);
        $this->assertEquals($dto->name, $exam->name);
        $this->assertEquals($dto->created_by, $exam->createdBy->id);
        $this->assertEquals($dto->node_id, $exam->node->id);
        $this->assertEquals($dto->course_id, $exam->course->id);
        $this->assertEquals($dto->duration_minutes, $exam->duration_minutes);
        $this->assertEquals($dto->passing_score, $exam->passing_score);
        $this->assertEquals($dto->max_attempts, $exam->max_attempts);
        $this->assertDatabaseHas('exams', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_exams_by_name()
    {
        Exam::factory()->create(['name' => 'Alpha Exam']);
        Exam::factory()->create(['name' => 'Beta Exam']);
        Exam::factory()->create(['name' => 'Gamma Exam']);

        $dto = ExamRepositoryDTO::fromArray([
            'name' => 'Alpha Exam',
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals('Alpha Exam', $exams->first()->name);
    }

    #[Test]
    public function it_gets_exams_by_description()
    {
        Exam::factory()->create(['description' => 'Alpha Exam']);
        Exam::factory()->create(['description' => 'Beta Exam']);
        Exam::factory()->create(['description' => 'Gamma Exam']);

        $dto = ExamRepositoryDTO::fromArray([
            'description' => 'Alpha Exam',
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals('Alpha Exam', $exams->first()->description);
    }

    #[Test]
    public function it_gets_exams_by_duration_minutes_range()
    {
        Exam::factory()->create(['duration_minutes' => 8, 'name' => 'Alpha Exam']);
        Exam::factory()->create(['duration_minutes' => 10, 'name' => 'Beta Exam']);
        Exam::factory()->create(['duration_minutes' => 12]);

        $dto = ExamRepositoryDTO::fromArray([
            'duration_minutes' => [7,11]
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals('Alpha Exam', $exams->first()->name);
        $this->assertEquals('Beta Exam', $exams->last()->name);
    }

    #[Test]
    public function it_gets_exams_by_passing_score_range()
    {
        Exam::factory()->create(['passing_score' => 8.5, 'name' => 'Alpha Exam']);
        Exam::factory()->create(['passing_score' => 6.5]);
        Exam::factory()->create(['passing_score' => 7.0, 'name' => 'Beta Exam']);

        $dto = ExamRepositoryDTO::fromArray([
            'passing_score' => [7,10]
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals('Alpha Exam', $exams->first()->name);
        $this->assertEquals('Beta Exam', $exams->last()->name);
    }

    #[Test]
    public function it_gets_exams_by_max_attempts()
    {
        Exam::factory()->create(['max_attempts' => 3]);
        Exam::factory()->create(['max_attempts' => 4, 'name' => 'Beta Exam']);
        Exam::factory()->create(['max_attempts' => 5]);

        $dto = ExamRepositoryDTO::fromArray([
            'max_attempts' => 4,
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals('Beta Exam', $exams->first()->name);
    }

    #[Test]
    public function it_gets_exams_by_is_active()
    {
        Exam::factory()->create(['is_active' => false]);
        Exam::factory()->create(['is_active' => true, 'name' => 'Beta Exam']);
        Exam::factory()->create(['is_active' => false]);

        $dto = ExamRepositoryDTO::fromArray([
            'is_active' => true,
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals('Beta Exam', $exams->first()->name);
    }

    #[Test]
    public function it_gets_exams_by_one_created_by()
    {
        $user = User::factory()->create(['id' => 99]);
        Exam::factory()->create(['created_by' => $user->id]);
        Exam::factory()->create(['created_by' => 100]);
        Exam::factory()->create(['created_by' => 101]);

        $dto = ExamRepositoryDTO::fromArray([
            'created_by' => $user->id,
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals($user->id, $exams->first()->createdBy->id);
    }

    #[Test]
    public function it_gets_exams_by_multiple_created_by()
    {
        $user1 = User::factory()->create(['id' => 99]);
        $user2 = User::factory()->create(['id' => 100]);

        Exam::factory()->create(['created_by' => $user1->id]);
        Exam::factory()->create(['created_by' => $user2->id]);
        Exam::factory()->create(['created_by' => 101]);

        $dto = ExamRepositoryDTO::fromArray([
            'created_by' => [$user1->id, $user2->id],
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals($user1->id, $exams->first()->createdBy->id);
        $this->assertEquals($user2->id, $exams->last()->createdBy->id);
    }

    #[Test]
    public function it_gets_exams_by_one_node_id()
    {
        $node = Node::factory()->create(['id' => 99]);
        Exam::factory()->create(['node_id' => $node->id]);
        Exam::factory()->create(['node_id' => 100]);
        Exam::factory()->create(['node_id' => 101]);

        $dto = ExamRepositoryDTO::fromArray([
            'node_id' => $node->id,
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals($node->id, $exams->first()->node->id);
    }

    #[Test]
    public function it_gets_exams_by_multiple_node_id()
    {
        $node1 = Node::factory()->create(['id' => 99]);
        $node2 = Node::factory()->create(['id' => 100]);

        Exam::factory()->create(['node_id' => $node1->id]);
        Exam::factory()->create(['node_id' => $node2->id]);
        Exam::factory()->create(['node_id' => 101]);

        $dto = ExamRepositoryDTO::fromArray([
            'node_id' => [$node1->id, $node2->id],
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals($node1->id, $exams->first()->node->id);
        $this->assertEquals($node2->id, $exams->last()->node->id);
    }

    #[Test]
    public function it_gets_exams_by_one_course_id()
    {
        $course = Course::factory()->create(['id' => 99]);
        Exam::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create(['course_id' => 100]);
        Exam::factory()->create(['course_id' => 101]);

        $dto = ExamRepositoryDTO::fromArray([
            'course_id' => $course->id,
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(1, $exams->total());
        $this->assertCount(1, $exams->items());
        $this->assertEquals($course->id, $exams->first()->course->id);
    }

    #[Test]
    public function it_gets_exams_by_multiple_course_id()
    {
        $course1 = Course::factory()->create(['id' => 99]);
        $course2 = Course::factory()->create(['id' => 100]);

        Exam::factory()->create(['course_id' => $course1->id]);
        Exam::factory()->create(['course_id' => $course2->id]);
        Exam::factory()->create(['course_id' => 101]);

        $dto = ExamRepositoryDTO::fromArray([
            'course_id' => [$course1->id, $course2->id],
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals($course1->id, $exams->first()->course->id);
        $this->assertEquals($course2->id, $exams->last()->course->id);
    }

    #[Test]
    public function it_gets_exams_by_created_at()
    {
        Exam::factory()->create(['created_at' => '2026-01-01']);
        $exam1 = Exam::factory()->create(['created_at' => '2026-01-03']);
        $exam2 = Exam::factory()->create(['created_at' => '2026-01-05']);

        $dto = ExamRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06']
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals($exam1->name , $exams->first()->name);
        $this->assertEquals($exam2->name , $exams->last()->name);
    }

    #[Test]
    public function it_gets_exams_by_updated_at()
    {
        Exam::factory()->create(['updated_at' => '2026-01-01']);
        $exam1 = Exam::factory()->create(['updated_at' => '2026-01-03']);
        $exam2 = Exam::factory()->create(['updated_at' => '2026-01-05']);

        $dto = ExamRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06']
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(2, $exams->total());
        $this->assertCount(2, $exams->items());
        $this->assertEquals($exam1->name , $exams->first()->name);
        $this->assertEquals($exam2->name , $exams->last()->name);
    }

    #[Test]
    public function it_gets_all_exams_when_no_filter_with_paginate_set()
    {
        Exam::factory()->count(10)->create();

        $dto = ExamRepositoryDTO::fromArray(['perPage' => 5]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(10, $exams->total());
        $this->assertCount(5, $exams->items());
    }

    #[Test]
    public function it_gets_all_exams_when_no_filter_with_no_paginate_set()
    {
        Exam::factory()->count(15)->create();

        $dto = ExamRepositoryDTO::fromArray([]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(15, $exams->total());
        $this->assertCount(10, $exams->items());
    }

    #[Test]
    public function it_gets_all_exams_when_perpage_is_all()
    {
        Exam::factory()->count(12)->create();

        $dto = ExamRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getExams($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_exams_when_no_filter_with_order_column_and_order_direction_set()
    {
        $exam1 = Exam::factory()->create(['name' => 'ExamC']);
        $exam2 = Exam::factory()->create(['name' => 'ExamA']);
        $exam3 = Exam::factory()->create(['name' => 'ExamB']);

        $dto = ExamRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $exams = $this->repository->getExams($dto);

        $this->assertEquals(3, $exams->total());
        $this->assertCount(3, $exams->items());
        $this->assertEquals($exam1->name, $exams[0]->name);
        $this->assertEquals($exam3->name, $exams[1]->name);
        $this->assertEquals($exam2->name, $exams[2]->name);
    }

    #[Test]
    public function it_gets_exam_by_id()
    {
        $exam = Exam::factory()->create(['name' => 'Specific Exam']);

        $foundExam = $this->repository->getExamById($exam->id);

        $this->assertNotNull($foundExam);
        $this->assertEquals('Specific Exam', $foundExam->name);
        $this->assertEquals($exam->id, $foundExam->id);
    }

    #[Test]
    public function it_updates_exam()
    {
        $oldExam = Exam::factory()->create([
            'name' => 'Test exam',
            'description' => 'old description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'duration_minutes' => 60,
            'passing_score' => 6.5,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $dto = ExamRepositoryDTO::fromArray([
            'name' => 'new exam',
            'description' => 'new description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'duration_minutes' => 60,
            'passing_score' => 6.5,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $updatedExam = $this->repository->update($dto, $oldExam);

        $this->assertInstanceOf(Exam::class, $updatedExam);
        $this->assertEquals($dto->name, $updatedExam->name);
        $this->assertEquals($dto->created_by, $updatedExam->createdBy->id);
        $this->assertEquals($dto->node_id, $updatedExam->node->id);
        $this->assertEquals($dto->course_id, $updatedExam->course->id);
        $this->assertEquals($dto->duration_minutes, $updatedExam->duration_minutes);
        $this->assertEquals($dto->passing_score, $updatedExam->passing_score);
        $this->assertEquals($dto->max_attempts, $updatedExam->max_attempts);
        $this->assertDatabaseHas('exams', ['name' => $dto->name]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();

        $exam = Exam::factory()->create([
            'name' => 'Test Exam',
            'created_by' => $oldUser,
        ]);

        $dto = ExamRepositoryDTO::fromArray([
            'created_by' => $newUser->id,
        ]);

        $updatedExam = $this->repository->update($dto, $exam);

        $this->assertInstanceOf(Exam::class, $updatedExam);
        $this->assertEquals($dto->created_by, $updatedExam->createdBy->id);
        $this->assertDatabaseHas('exams', ['created_by' => $dto->created_by]);
    }

    #[Test]
    public function it_deletes_exam()
    {
        $exam = Exam::factory()->create();

        $this->repository->delete($exam);

        $this->assertSoftDeleted('exams', ['id' => $exam->id]);
    }
}
