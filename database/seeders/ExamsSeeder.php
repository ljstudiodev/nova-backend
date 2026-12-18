<?php

namespace Database\Seeders;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Node;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExamsSeeder extends Seeder
{
    /**
     * Seed exams, exam questions e exam attempts.
     *
     * Depende de: Users, Courses, Nodes
     */
    public function run(): void
    {
        $creator = User::first();
        $courses = Course::all();
        $nodes = Node::all();
        $students = User::whereHas('roles', fn($q) => $q->where('name', RoleNames::STUDENT->value))->get();

        if (!$creator) {
            $this->command->error('✗ Users must be seeded first!');
            return;
        }

        if ($courses->isEmpty()) {
            $this->command->error('✗ Courses must be seeded first!');
            return;
        }

        // 1. Criar exames
        $exams = $this->createExams($creator, $courses, $nodes);

        // 2. Criar questões para cada exame
        $this->createExamQuestions($exams);

        // 3. Criar tentativas de exame para os estudantes
        $this->createExamAttempts($students, $exams);

        $this->command->info('✓ Exams seeded: ' . Exam::count());
        $this->command->info('✓ Exam Questions seeded: ' . ExamQuestion::count());
        $this->command->info('✓ Exam Attempts seeded: ' . ExamAttempt::count());
    }

    private function createExams(User $creator, $courses, $nodes): array
    {
        // --- Provas de módulo (node_id only, course_id = null) ---
        $nodeExams = [
            [
                'name'        => 'Curso 59',
                'description' => 'Descrição de exemplo 1',
                'node_name'   => 'Curso 3',
                'duration_minutes' => 60,
                'passing_score'    => 70,
                'max_attempts'     => 3,
            ],
            [
                'name'        => 'Curso 60',
                'description' => 'Descrição de exemplo 2',
                'node_name'   => 'Módulo 2',
                'duration_minutes' => 45,
                'passing_score'    => 65,
                'max_attempts'     => 2,
            ],
            [
                'name'        => 'Curso 61',
                'description' => 'Descrição de exemplo 3',
                'node_name'   => 'Curso 33',
                'duration_minutes' => 90,
                'passing_score'    => 75,
                'max_attempts'     => 2,
            ],
            [
                'name'        => 'Curso 62',
                'description' => 'Descrição de exemplo 4',
                'node_name'   => 'Curso 24',
                'duration_minutes' => 30,
                'passing_score'    => 60,
                'max_attempts'     => 5,
            ],
            [
                'name'        => 'Curso 63',
                'description' => 'Descrição de exemplo 5',
                'node_name'   => 'Curso 45',
                'duration_minutes' => 45,
                'passing_score'    => 70,
                'max_attempts'     => 3,
            ],
        ];

        // --- Provas finais de curso (course_id only, node_id = null) ---
        $courseExams = [
            [
                'name'        => 'Curso 64',
                'description' => 'Descrição de exemplo 6',
                'course_name' => 'Curso 2',
                'duration_minutes' => 90,
                'passing_score'    => 70,
                'max_attempts'     => 3,
            ],
            [
                'name'        => 'Curso 65',
                'description' => 'Descrição de exemplo 7',
                'course_name' => 'Curso 11',
                'duration_minutes' => 120,
                'passing_score'    => 70,
                'max_attempts'     => 3,
            ],
            [
                'name'        => 'Curso 66',
                'description' => 'Descrição de exemplo 8',
                'course_name' => 'Curso 23',
                'duration_minutes' => 60,
                'passing_score'    => 65,
                'max_attempts'     => 3,
            ],
            [
                'name'        => 'Curso 67',
                'description' => 'Descrição de exemplo 9',
                'course_name' => 'Curso 32',
                'duration_minutes' => 90,
                'passing_score'    => 75,
                'max_attempts'     => 2,
            ],
            [
                'name'        => 'Curso 68',
                'description' => 'Descrição de exemplo 10',
                'course_name' => 'Curso 39',
                'duration_minutes' => 60,
                'passing_score'    => 70,
                'max_attempts'     => 3,
            ],
            [
                'name'        => 'Curso 69',
                'description' => 'Descrição de exemplo 11',
                'course_name' => 'Curso 44',
                'duration_minutes' => 60,
                'passing_score'    => 70,
                'max_attempts'     => 3,
            ],
            [
                'name'        => 'Curso 70',
                'description' => 'Descrição de exemplo 12',
                'course_name' => 'Curso 52',
                'duration_minutes' => 45,
                'passing_score'    => 65,
                'max_attempts'     => 3,
            ],
        ];

        $createdExams = [];

        // Criar provas de módulo (node_id only, course_id = null)
        foreach ($nodeExams as $examData) {
            $node = $nodes->firstWhere('name', $examData['node_name']);

            if (!$node) {
                continue; // nó não encontrado no banco, pular
            }

            $exam = Exam::firstOrCreate(
                ['name' => $examData['name']],
                [
                    'description'      => $examData['description'],
                    'created_by'       => $creator->id,
                    'node_id'          => $node->id,
                    'course_id'        => null,
                    'duration_minutes' => $examData['duration_minutes'],
                    'passing_score'    => $examData['passing_score'],
                    'max_attempts'     => $examData['max_attempts'],
                    'is_active'        => true,
                ]
            );

            $createdExams[] = $exam;
        }

        // Criar provas finais de curso (course_id only, node_id = null)
        foreach ($courseExams as $examData) {
            $course = $courses->firstWhere('name', $examData['course_name']);

            if (!$course) {
                continue; // curso não encontrado no banco, pular
            }

            $exam = Exam::firstOrCreate(
                ['name' => $examData['name']],
                [
                    'description'      => $examData['description'],
                    'created_by'       => $creator->id,
                    'node_id'          => null,
                    'course_id'        => $course->id,
                    'duration_minutes' => $examData['duration_minutes'],
                    'passing_score'    => $examData['passing_score'],
                    'max_attempts'     => $examData['max_attempts'],
                    'is_active'        => true,
                ]
            );

            $createdExams[] = $exam;
        }

        return $createdExams;
    }

    /**
     * Retorna o banco de questões indexado pelo nome do exame.
     * Cada questão tem: question, question_type, options (array|null), correct_answer, score.
     */
    private function getQuestionsBank(): array
    {
        return [

            // ── Módulo: Curso 3 ────────────────────────────────
            'Curso 59' => [
                [
                    'question'       => 'Pergunta de exemplo 1',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 2',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 3',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 4',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
            ],

            // ── Módulo: Módulo 2 ───────────────────────────────────────────
            'Curso 60' => [
                [
                    'question'       => 'Pergunta de exemplo 5',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 6',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 7',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 8',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
            ],

            // ── Módulo: Curso 33 ─────────────────────────────────────────
            'Curso 61' => [
                [
                    'question'       => 'Pergunta de exemplo 9',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 10',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 11',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 12',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
            ],

            // ── Módulo: Curso 24 ────────────────────────────────
            'Curso 62' => [
                [
                    'question'       => 'Pergunta de exemplo 13',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 14',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 15',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 16',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
            ],

            // ── Módulo: Curso 45 ───────────────────────────────────────
            'Curso 63' => [
                [
                    'question'       => 'Pergunta de exemplo 17',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 18',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 19',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 20',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 2 ──────────────────────
            'Curso 64' => [
                [
                    'question'       => 'Pergunta de exemplo 21',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 22',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 23',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 24',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 11 ─────────────────────────────
            'Curso 65' => [
                [
                    'question'       => 'Pergunta de exemplo 25',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 26',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 27',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 28',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 23 ──────────────────────────────
            'Curso 66' => [
                [
                    'question'       => 'Pergunta de exemplo 29',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 30',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 31',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 32',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 32 ────────────────────────────
            'Curso 67' => [
                [
                    'question'       => 'Pergunta de exemplo 33',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 34',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 35',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 36',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 39 ───────────────────────────────
            'Curso 68' => [
                [
                    'question'       => 'Pergunta de exemplo 37',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 38',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 39',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'c',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 40',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 44 ───────────────────────────
            'Curso 69' => [
                [
                    'question'       => 'Pergunta de exemplo 41',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 42',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 43',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 44',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
            ],

            // ── Prova Final: Curso 52 ─────────────────────────
            'Curso 70' => [
                [
                    'question'       => 'Pergunta de exemplo 45',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 46',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'a',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 47',
                    'question_type'  => 'multiple_choice',
                    'options'        => ['a' => 'Alternativa A', 'b' => 'Alternativa B', 'c' => 'Alternativa C', 'd' => 'Alternativa D'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
                [
                    'question'       => 'Pergunta de exemplo 48',
                    'question_type'  => 'simple_choice',
                    'options'        => ['a' => 'Verdadeiro', 'b' => 'Falso'],
                    'correct_answer' => 'b',
                    'score'          => 2,
                ],
            ],

        ];
    }

    private function createExamQuestions(array $exams): void
    {
        $bank = $this->getQuestionsBank();

        foreach ($exams as $exam) {
            $questions = $bank[$exam->name] ?? [];

            if (empty($questions)) {
                continue;
            }

            foreach ($questions as $questionData) {
                ExamQuestion::firstOrCreate(
                    [
                        'exam_id'  => $exam->id,
                        'question' => $questionData['question'],
                    ],
                    [
                        'question_type'  => $questionData['question_type'],
                        'options'        => $questionData['options'],
                        'correct_answer' => $questionData['correct_answer'],
                        'score'          => $questionData['score'],
                    ]
                );
            }
        }
    }

    private function createExamAttempts($students, array $exams): void
    {
        if ($students->isEmpty() || empty($exams)) {
            return;
        }

        foreach ($students as $student) {
            // Cada estudante faz de 1 a 3 exames aleatórios
            $randomExams = collect($exams)->random(min(3, count($exams)));

            foreach ($randomExams as $exam) {
                // Simular 1-2 tentativas por exame
                $attempts = rand(1, 2);

                for ($i = 1; $i <= $attempts; $i++) {
                    $score      = rand(40, 100);
                    $startedAt  = now()->subDays(rand(1, 30))->subHours(rand(1, 12));
                    $completedAt = (clone $startedAt)->addMinutes(rand(15, $exam->duration_minutes));

                    ExamAttempt::firstOrCreate(
                        [
                            'user_id'        => $student->id,
                            'exam_id'        => $exam->id,
                            'attempt_number' => $i,
                        ],
                        [
                            'user_id'        => $student->id,
                            'exam_id'        => $exam->id,
                            'attempt_number' => $i,
                            'score'          => $score,
                            'answers'        => json_encode($this->generateRandomAnswers()),
                            'passed'         => $score >= $exam->passing_score,
                            'started_at'     => $startedAt->format('Y-m-d H:i:s'),
                            'completed_at'   => $completedAt->format('Y-m-d H:i:s'),
                        ]
                    );
                }
            }
        }
    }

    private function generateRandomAnswers(): array
    {
        $options = ['a', 'b', 'c', 'd'];
        $answers = [];

        for ($i = 1; $i <= 10; $i++) {
            $answers["q{$i}"] = $options[array_rand($options)];
        }

        return $answers;
    }
}
