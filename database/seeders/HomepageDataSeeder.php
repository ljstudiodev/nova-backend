<?php

namespace Database\Seeders;

use App\Enums\TrainingTypes;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Training;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * HomepageDataSeeder
 *
 * Popula dados completos para demonstrar todas as seções da Home:
 *   1) Continuar Última Aula   → última entrada em user_progress (com progress_time)
 *   2) Cursos em Progresso     → agrupamento de user_progress por curso
 *   3) Cursos que Pode Gostar  → cursos não matriculados com mesma entity ou training
 *
 * Pré-requisito: UsersSeeder (student1@test.com deve existir)
 *
 * Uso:
 *   php artisan db:seed --class=HomepageDataSeeder
 *
 * Para reset completo:
 *   php artisan migrate:fresh --seed --seeder=DevelopmentSeeder
 *   php artisan db:seed --class=HomepageDataSeeder
 */
class HomepageDataSeeder extends Seeder
{
    // ─── Configuração ────────────────────────────────────────────────────────

    /** E-mail do aluno que será populado */
    private const STUDENT_EMAIL = 'test@example.com';

    /**
     * Entidades (empresas/marcas) com cores distintas.
     * Sem logos — o frontend exibirá as iniciais do nome.
     */
    private array $entitiesData = [
        [
            'name'            => 'Empresa 1',
            'dominant_color'  => '#1ba0d7',
            'secondary_color' => '#0070ad',
        ],
        [
            'name'            => 'Curso 81',
            'dominant_color'  => '#ff9900',
            'secondary_color' => '#e47911',
        ],
        [
            'name'            => 'Empresa 3',
            'dominant_color'  => '#00a4ef',
            'secondary_color' => '#0078d4',
        ],
    ];

    /**
     * Trainings → Courses → Nodes → Lessons
     *
     * Cursos que o aluno FAZ PROGRESSO (enrolled=true, progress=true):
     *   - Curso 82  (Empresa 1)
     *   - Curso 115  (Empresa 2)
     *   - Curso E Fundamentos  (Empresa 3)
     *   - Curso 90  (Empresa 1) ← só iniciou
     *
     * Cursos que o aluno está MATRICULADO mas SEM progresso (aparecem no /users/{id}/courses):
     *   - Curso 165  (Empresa 3)
     *
     * Cursos NÃO matriculados (aparecem como SUGESTÃO):
     *   - Curso B, Curso C  (mesma entity Empresa 1)
     *   - Curso 134, SAA-C03 Avançado  (mesma entity Empresa 2)
     *   - Curso 149, MS-900 Fundamentos  (mesma entity Empresa 3)
     */
    private array $structure = [
        // ─── EMPRESA 1 ────────────────────────────────────────────────────────────
        [
            'entity'        => 'Empresa 1',
            'training_name' => 'Programa 3',
            'training_type' => TrainingTypes::TECHNICAL,
            'courses' => [
                [
                    'name'  => 'Curso 82',
                    'price' => 0,
                    'nodes' => [
                        [
                            'name'    => 'Módulo 1',
                            'lessons' => [
                                'Curso 34',
                                'Aula 1',
                                'Curso 83',
                            ],
                        ],
                        [
                            'name'    => 'Curso 84',
                            'lessons' => [
                                'Curso 85',
                                'Curso 86',
                                'Curso 87',
                            ],
                        ],
                        [
                            'name'    => 'Curso 88',
                            'lessons' => [
                                'Curso 89',
                            ],
                        ],
                    ],
                ],
                [
                    'name'  => 'Curso 90',
                    'price' => 0,
                    'nodes' => [
                        [
                            'name'    => 'Curso 91',
                            'lessons' => [
                                'Curso 92',
                                'Curso 93',
                                'Curso 94',
                            ],
                        ],
                        [
                            'name'    => 'Curso 95',
                            'lessons' => [
                                'Curso 96',
                                'Curso 97',
                                'Curso 98',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'entity'        => 'Empresa 1',
            'training_name' => 'Programa 4',
            'training_type' => TrainingTypes::TECHNICAL,
            'courses' => [
                [
                    'name'  => 'Curso 99',
                    'price' => 350,
                    'nodes' => [
                        [
                            'name'    => 'Curso 100',
                            'lessons' => [
                                'Curso 101',
                                'Curso 102',
                                'Curso 103',
                            ],
                        ],
                        [
                            'name'    => 'Curso 104',
                            'lessons' => [
                                'Curso 105',
                                'Curso 106',
                            ],
                        ],
                    ],
                ],
                [
                    'name'  => 'Curso 107',
                    'price' => 300,
                    'nodes' => [
                        [
                            'name'    => 'Curso 108',
                            'lessons' => [
                                'Curso 109',
                                'Curso 110',
                                'Curso 111',
                            ],
                        ],
                        [
                            'name'    => 'Curso 112',
                            'lessons' => [
                                'Curso 113',
                                'Curso 114',
                            ],
                        ],
                    ],
                ],
            ],
        ],

        // ─── Empresa 2 ──────────────────────────────────────────────────────────────
        [
            'entity'        => 'Curso 81',
            'training_name' => 'Programa 5',
            'training_type' => TrainingTypes::OPERATIONS,
            'courses' => [
                [
                    'name'  => 'Curso 115',
                    'price' => 0,
                    'nodes' => [
                        [
                            'name'    => 'Curso 116',
                            'lessons' => [
                                'Curso 117',
                                'Curso 118',
                                'Curso 119',
                            ],
                        ],
                        [
                            'name'    => 'Curso 120',
                            'lessons' => [
                                'Curso 121',
                                'Curso 122',
                                'Curso 123',
                            ],
                        ],
                        [
                            'name'    => 'Armazenamento',
                            'lessons' => [
                                'Curso 124',
                                'Curso 125',
                            ],
                        ],
                    ],
                ],
                [
                    'name'  => 'Curso 126',
                    'price' => 450,
                    'nodes' => [
                        [
                            'name'    => 'Curso 127',
                            'lessons' => [
                                'Curso 128',
                                'Curso 129',
                                'Curso 130',
                            ],
                        ],
                        [
                            'name'    => 'Curso 131',
                            'lessons' => [
                                'Curso 132',
                                'Curso 133',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'entity'        => 'Curso 81',
            'training_name' => 'Programa 6',
            'training_type' => TrainingTypes::OPERATIONS,
            'courses' => [
                [
                    'name'  => 'Curso 134',
                    'price' => 400,
                    'nodes' => [
                        [
                            'name'    => 'CI/CD na Empresa 2',
                            'lessons' => [
                                'Curso 135',
                                'Curso 136',
                                'Curso 137',
                            ],
                        ],
                        [
                            'name'    => 'Curso 138',
                            'lessons' => [
                                'Curso 139',
                                'Curso 140',
                            ],
                        ],
                    ],
                ],
            ],
        ],

        // ─── EMPRESA 3 ────────────────────────────────────────────────────────
        [
            'entity'        => 'Empresa 3',
            'training_name' => 'Programa 7',
            'training_type' => TrainingTypes::OPERATIONS,
            'courses' => [
                [
                    'name'  => 'Curso 141',
                    'price' => 0,
                    'nodes' => [
                        [
                            'name'    => 'Curso 142',
                            'lessons' => [
                                'Curso 143',
                                'Curso 144',
                                'Curso 145',
                            ],
                        ],
                        [
                            'name'    => 'Curso 146',
                            'lessons' => [
                                'Curso 147',
                                'Curso 148',
                            ],
                        ],
                    ],
                ],
                [
                    'name'  => 'Curso 149',
                    'price' => 400,
                    'nodes' => [
                        [
                            'name'    => 'Curso 150',
                            'lessons' => [
                                'Curso 151',
                                'Curso 152',
                                'Curso 153',
                            ],
                        ],
                        [
                            'name'    => 'Curso 154',
                            'lessons' => [
                                'Curso 155',
                                'Curso 156',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'entity'        => 'Empresa 3',
            'training_name' => 'Programa 8',
            'training_type' => TrainingTypes::COMMERCIAL,
            'courses' => [
                [
                    'name'  => 'Curso 157',
                    'price' => 0,
                    'nodes' => [
                        [
                            'name'    => 'Curso 158',
                            'lessons' => [
                                'Curso 159',
                                'Curso 160',
                                'Curso 161',
                            ],
                        ],
                        [
                            'name'    => 'Curso 162',
                            'lessons' => [
                                'Curso 163',
                                'Curso 164',
                            ],
                        ],
                    ],
                ],
                [
                    'name'  => 'Curso 165',
                    'price' => 0,
                    'nodes' => [
                        [
                            'name'    => 'Curso 166',
                            'lessons' => [
                                'Curso 167',
                                'Curso 168',
                                'Curso 169',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    // ─── Progresso do aluno ───────────────────────────────────────────────────

    /**
     * Define quais lições o aluno tem progresso, com timestamps e progresso.
     *
     * Estrutura: 'Nome da Aula' => [is_completed, progress_time (H:i:s), days_ago]
     *
     * A aula com days_ago = 0 terá updated_at = now() e será a "última aula".
     * Todas as aulas são ordenadas da mais antiga para a mais recente.
     */
    private array $studentProgress = [
        // ── Curso 82 ── 5 aulas concluídas, 1 em andamento (última)
        'Curso 34'                      => [true,  '00:32:15', 14],
        'Aula 1'                => [true,  '00:28:40', 12],
        'Curso 83'    => [true,  '00:45:30', 10],
        'Curso 85'                => [true,  '00:22:10', 8],
        'Curso 86'                  => [true,  '00:19:45', 5],
        'Curso 87'               => [false, '00:14:20', 0], // ← ÚLTIMA AULA (hoje)

        // ── Curso 115 ── 3 concluídas, 1 em andamento
        'Curso 117'              => [true,  '00:15:00', 22],
        'Curso 118'       => [true,  '00:38:30', 20],
        'Curso 119' => [true, '00:21:00', 18],
        'Curso 121'                      => [false, '00:09:10', 15],

        // ── Curso 141 ── 1 concluída, 1 em andamento
        'Curso 143'         => [true,  '00:18:00', 28],
        'Curso 144' => [false, '00:11:00', 26],

        // ── Curso 90 ── só iniciou (1 aula, sem completar)
        'Curso 92'               => [false, '00:05:30', 6],
    ];

    /**
     * Cursos que o aluno está matriculado SEM ter feito nenhum progresso.
     * Aparecerão em /users/{id}/courses mas NÃO em "cursos em progresso".
     */
    private array $enrolledWithoutProgress = [
        'Curso 165',
    ];

    // ─── Run ─────────────────────────────────────────────────────────────────

    public function run(): void
    {
        $this->command->info('');
        $this->command->info('🏠  HomepageDataSeeder — populando dados para a Home...');

        $student = User::where('email', self::STUDENT_EMAIL)->first();

        if (! $student) {
            $this->command->error('Aluno não encontrado: ' . self::STUDENT_EMAIL);
            $this->command->error('Execute UsersSeeder primeiro: php artisan db:seed --class=UsersSeeder');
            return;
        }

        $this->command->info("👤  Aluno: {$student->name} ({$student->email})");

        // ── 1. Criar entidades, trainings, cursos, nodes, aulas ────────────
        $this->command->info("\n📦  Criando hierarquia de cursos...");
        [$entities, $trainings, $courses, $lessons] = $this->seedCourseHierarchy($student);

        // ── 2. Matricular aluno nos cursos relevantes ───────────────────────
        $this->command->info("\n📝  Matriculando aluno nos cursos...");
        $this->enrollStudent($student, $courses, $lessons);

        // ── 3. Criar entradas de user_progress ─────────────────────────────
        $this->command->info("\n📊  Criando progresso por aula...");
        $this->seedUserProgress($student, $lessons);

        // ── Resumo ──────────────────────────────────────────────────────────
        $this->printSummary($student);
    }

    // ─── Hierarquia de cursos ─────────────────────────────────────────────────

    private function seedCourseHierarchy(User $creator): array
    {
        $entities  = [];
        $trainings = [];
        $courses   = [];
        $lessons   = [];

        foreach ($this->entitiesData as $entityData) {
            $entity = Entity::firstOrCreate(
                ['name' => $entityData['name']],
                [
                    'dominant_color'  => $entityData['dominant_color'],
                    'secondary_color' => $entityData['secondary_color'],
                    // Empty string → EntityResource returns null → frontend shows initials
                    'logo'            => '',
                ],
            );
            $entities[$entity->name] = $entity;
        }

        foreach ($this->structure as $trainingData) {
            $entity = $entities[$trainingData['entity']] ?? null;
            if (! $entity) continue;

            $training = Training::firstOrCreate(
                ['name' => $trainingData['training_name']],
                [
                    'training_type' => $trainingData['training_type']->value,
                    'entity_id'     => $entity->id,
                ],
            );
            $trainings[$training->name] = $training;

            foreach ($trainingData['courses'] as $courseData) {
                $course = Course::firstOrCreate(
                    ['name' => $courseData['name'], 'training_id' => $training->id],
                    [
                        'price'         => $courseData['price'],
                        'workload'      => $courseData['workload'] ?? 10,
                        'created_by'    => $creator->id,
                        'instructor_id' => $creator->id,
                        'supervisor_id' => $creator->id,
                        'is_active'     => true,
                    ],
                );

                // Bancos já populados têm esses cursos como inativos (default da coluna)
                if (! $course->is_active) {
                    $course->update(['is_active' => true]);
                }
                $courses[$course->name] = $course;

                foreach ($courseData['nodes'] as $nodeIndex => $nodeData) {
                    $node = Node::firstOrCreate(
                        ['name' => $nodeData['name'], 'course_id' => $course->id],
                        ['order' => $nodeIndex + 1],
                    );

                    foreach ($nodeData['lessons'] as $lessonIndex => $lessonName) {
                        $lesson = Lesson::firstOrCreate(
                            ['name' => $lessonName, 'node_id' => $node->id],
                            ['order' => $lessonIndex + 1],
                        );
                        $lessons[$lesson->name] = $lesson;
                    }
                }
            }
        }

        $this->command->info('  ✓ Entities  : ' . count($entities));
        $this->command->info('  ✓ Trainings : ' . count($trainings));
        $this->command->info('  ✓ Courses   : ' . count($courses));
        $this->command->info('  ✓ Lessons   : ' . count($lessons));

        return [$entities, $trainings, $courses, $lessons];
    }

    // ─── Matrículas ───────────────────────────────────────────────────────────

    private function enrollStudent(User $student, array $courses, array $lessons): void
    {
        $now = Carbon::now();

        // Cursos que aparecem em user_progress → matricular automaticamente
        $progressCourseNames = $this->getProgressCourseNames($lessons);

        $allEnrollCourseNames = array_unique(
            array_merge($progressCourseNames, $this->enrolledWithoutProgress),
        );

        foreach ($allEnrollCourseNames as $courseName) {
            $course = $courses[$courseName] ?? null;
            if (! $course) {
                $this->command->warn("  ⚠ Curso não encontrado para matrícula: {$courseName}");
                continue;
            }

            DB::table('user_has_courses')->insertOrIgnore([
                'user_id'      => $student->id,
                'course_id'    => $course->id,
                'completed_at' => null,
                'created_at'   => $now->copy()->subDays(60),
                'updated_at'   => $now->copy()->subDays(60),
            ]);

            $this->command->info("  ✓ Matriculado: {$courseName}");
        }
    }

    /**
     * Retorna os nomes dos cursos que contêm as lições com progresso.
     * Faz uma query para descobrir a qual curso cada lesson pertence.
     */
    private function getProgressCourseNames(array $lessons): array
    {
        $lessonNames = array_keys($this->studentProgress);
        $courseNames = [];

        foreach ($lessonNames as $lessonName) {
            $lesson = $lessons[$lessonName] ?? null;
            if (! $lesson) continue;

            // lesson → node → course
            $courseName = DB::table('lessons')
                ->join('nodes', 'lessons.node_id', '=', 'nodes.id')
                ->join('courses', 'nodes.course_id', '=', 'courses.id')
                ->where('lessons.id', $lesson->id)
                ->value('courses.name');

            if ($courseName) {
                $courseNames[] = $courseName;
            }
        }

        return array_unique($courseNames);
    }

    // ─── Progresso por aula ───────────────────────────────────────────────────

    private function seedUserProgress(User $student, array $lessons): void
    {
        $now = Carbon::now();
        $lastLessonName = null;
        $lastDaysAgo = PHP_INT_MAX;

        foreach ($this->studentProgress as $lessonName => [$isCompleted, $progressTime, $daysAgo]) {
            if ($daysAgo < $lastDaysAgo) {
                $lastDaysAgo    = $daysAgo;
                $lastLessonName = $lessonName;
            }
        }

        foreach ($this->studentProgress as $lessonName => [$isCompleted, $progressTime, $daysAgo]) {
            $lesson = $lessons[$lessonName] ?? null;

            if (! $lesson) {
                $this->command->warn("  ⚠ Aula não encontrada: {$lessonName}");
                continue;
            }

            $updatedAt   = $daysAgo === 0 ? $now->copy() : $now->copy()->subDays($daysAgo);
            $completedAt = $isCompleted ? $updatedAt->copy() : null;

            // progress_time: armazenado como inteiro de segundos
            [$h, $m, $s] = explode(':', $progressTime);
            $progressSeconds = ($h * 3600) + ($m * 60) + $s;

            DB::table('user_progress')->updateOrInsert(
                [
                    'user_id'   => $student->id,
                    'lesson_id' => $lesson->id,
                ],
                [
                    'is_completed' => $isCompleted ? 1 : 0,
                    'progress_time' => $progressSeconds,
                    'completed_at'  => $completedAt,
                    'created_at'    => $updatedAt,
                    'updated_at'    => $updatedAt,
                ],
            );

            $flag = $lessonName === $lastLessonName ? ' ← ÚLTIMA AULA' : '';
            $status = $isCompleted ? '✓' : '○';
            $this->command->info("  {$status} [{$progressTime}] {$lessonName}{$flag}");
        }
    }

    // ─── Resumo ───────────────────────────────────────────────────────────────

    private function printSummary(User $student): void
    {
        $enrolledCount = DB::table('user_has_courses')
            ->where('user_id', $student->id)
            ->count();

        $progressCount = DB::table('user_progress')
            ->where('user_id', $student->id)
            ->count();

        $completedCount = DB::table('user_progress')
            ->where('user_id', $student->id)
            ->where('is_completed', 1)
            ->count();

        $lastLesson = DB::table('user_progress')
            ->join('lessons', 'user_progress.lesson_id', '=', 'lessons.id')
            ->where('user_progress.user_id', $student->id)
            ->orderByDesc('user_progress.updated_at')
            ->select('lessons.name', 'user_progress.progress_time', 'user_progress.updated_at')
            ->first();

        $this->command->info('');
        $this->command->info('========================================');
        $this->command->info('  ✅  HomepageDataSeeder concluído!');
        $this->command->info('========================================');
        $this->command->info("  Aluno     : {$student->email}");
        $this->command->info("  Senha     : password123");
        $this->command->info("  Matrículas: {$enrolledCount} cursos");
        $this->command->info("  Progresso : {$progressCount} aulas ({$completedCount} concluídas)");

        if ($lastLesson) {
            $this->command->info("  Última aula: {$lastLesson->name} ({$lastLesson->updated_at})");
        }

        $this->command->info('');
        $this->command->info('  Home page sections expected:');
        $this->command->info('  📺  Última Aula   → Curso 87 (Empresa 1, 14min)');
        $this->command->info('  📚  Em Progresso  → 4 cursos (Curso A, Curso B, Curso E, Curso A)');
        $this->command->info('  💡  Sugestões     → cursos não matriculados da Empresa 1, Empresa 2 e Empresa 3');
        $this->command->info('========================================');
    }
}
