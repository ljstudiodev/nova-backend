<?php

namespace Database\Seeders;

use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Enums\QuestionTypes;
use App\Enums\RoleNames;
use App\Enums\TrainingTypes;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Cenário determinístico para testar/demonstrar o fluxo do aluno em STAGING.
 *
 * Não apaga nada e só usa firstOrCreate/updateOrInsert: pode rodar várias vezes
 * sobre o banco existente. NUNCA usar migrate:fresh em staging.
 *
 * Uso:
 *   php artisan db:seed --class=StagingSeeder
 *
 * Requer STAGING_SEED_PASSWORD no .env (senha dos 3 usuários de teste).
 * Pressupõe roles e tenants já criados (DatabaseSeeder / CreateRoles).
 *
 * Cenário:
 *   - admin@staging.test, trainer@staging.test, student@staging.test
 *   - Trainer com 3 cursos de 2 módulos: Curso 2 (gratuito),
 *     Curso 11 (R$ 300) e Curso 23 (gratuito)
 *   - Aluno matriculado nos dois primeiros (pagamento free e card aprovado)
 *     e NÃO no terceiro; uma trilha com os dois cursos matriculados
 *   - 1 prova por módulo e 1 prova final por curso (nunca os dois vínculos juntos),
 *     4 questões de 25 pontos, nota mínima 75, simple_choice
 */
class StagingSeeder extends Seeder
{
    private const EMAIL_DOMAIN = 'staging.test';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('Este seeder não pode ser executado em produção!');
            return;
        }

        $password = env('STAGING_SEED_PASSWORD');
        if (! $password) {
            $this->command->error('Defina STAGING_SEED_PASSWORD no .env antes de rodar este seeder.');
            return;
        }

        $this->command->info('Seeding de staging (idempotente)...');

        [$admin, $trainer, $student] = $this->seedUsers($password);
        $courses = $this->seedCourses($trainer);
        $this->seedExams($courses, $trainer);
        $this->seedEnrollments($student, $trainer, $courses);
        $this->seedTrail($trainer, [$courses['Curso 2'], $courses['Curso 11']]);

        $this->command->info('Staging pronto. Usuários: admin@' . self::EMAIL_DOMAIN
            . ', trainer@' . self::EMAIL_DOMAIN . ', student@' . self::EMAIL_DOMAIN);
    }

    /** @return array{0: User, 1: User, 2: User} */
    private function seedUsers(string $password): array
    {
        // Trainer e Student sempre tem tenant: sem nenhum tenant seedado falha aqui, nao grava user sem tenant.
        $tenant = Tenant::where('is_default', true)->first() ?? Tenant::firstOrFail();

        $definitions = [
            ['Admin Staging', 'admin', RoleNames::ADMIN->value, '90000000001', '11990000001'],
            ['Trainer Staging', 'trainer', RoleNames::TRAINER->value, '90000000002', '11990000002'],
            ['Student Staging', 'student', RoleNames::STUDENT->value, '90000000003', '11990000003'],
        ];

        $users = [];
        foreach ($definitions as [$name, $alias, $role, $doc, $phone]) {
            $user = User::firstOrCreate(
                ['email' => "{$alias}@" . self::EMAIL_DOMAIN],
                [
                    'name' => $name,
                    'user_doc' => $doc,
                    'phone' => $phone,
                    'password' => Hash::make($password),
                    // Admin nunca tem tenant; Trainer e Student sempre tem.
                    'tenant_id' => $role === RoleNames::ADMIN->value ? null : $tenant->id,
                ]
            );

            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            if (! $user->hasAnyRole()) {
                $user->assignRole($role);
            }

            $users[] = $user;
        }

        return $users;
    }

    /** @return array<string, Course> indexado pelo nome do curso */
    private function seedCourses(User $trainer): array
    {
        $entity = Entity::firstOrCreate(
            ['name' => 'Curso 73'],
            ['dominant_color' => '#1a73e8', 'secondary_color' => '#4285f4']
        );

        $structure = [
            [
                'training' => 'Programa 1',
                'type' => TrainingTypes::OPERATIONS->value,
                'courses' => [
                    'Curso 2' => [
                        'price' => 0,
                        'nodes' => [
                            'Curso 3' => ['Curso 4', 'Curso 74', 'Curso 6'],
                            'Módulo 3' => ['Curso 8', 'Curso 9'],
                        ],
                    ],
                    'Curso 11' => [
                        'price' => 300,
                        'nodes' => [
                            'Curso 12' => ['Curso 13', 'Curso 14', 'Curso 15'],
                            'Módulo 2' => ['Curso 16', 'Aula 2', 'Aula 3'],
                        ],
                    ],
                ],
            ],
            [
                'training' => 'Programa 2',
                'type' => TrainingTypes::COMMERCIAL->value,
                'courses' => [
                    'Curso 23' => [
                        'price' => 0,
                        'nodes' => [
                            'Curso 24' => ['Curso 25', 'Curso 26'],
                            'Curso 28' => ['Curso 29', 'Curso 30'],
                        ],
                    ],
                ],
            ],
        ];

        $courses = [];
        foreach ($structure as $trainingData) {
            $training = Training::firstOrCreate(
                ['name' => $trainingData['training'], 'entity_id' => $entity->id],
                ['training_type' => $trainingData['type']]
            );

            foreach ($trainingData['courses'] as $courseName => $courseData) {
                $course = Course::firstOrCreate(
                    ['name' => $courseName, 'training_id' => $training->id],
                    [
                        'price' => $courseData['price'],
                        'workload' => 10,
                        'created_by' => $trainer->id,
                        'instructor_id' => $trainer->id,
                        'supervisor_id' => $trainer->id,
                        'is_active' => true,
                    ]
                );

                $order = 1;
                foreach ($courseData['nodes'] as $nodeName => $lessons) {
                    $node = Node::firstOrCreate(
                        ['name' => $nodeName, 'course_id' => $course->id],
                        ['order' => $order++]
                    );

                    foreach ($lessons as $lessonOrder => $lessonName) {
                        Lesson::firstOrCreate(
                            ['name' => $lessonName, 'node_id' => $node->id],
                            ['order' => $lessonOrder + 1]
                        );
                    }
                }

                $courses[$courseName] = $course;
            }
        }

        return $courses;
    }

    /** Uma prova por módulo e uma final por curso; vínculo sempre exclusivo (node_id XOR course_id). */
    private function seedExams(array $courses, User $trainer): void
    {
        foreach ($courses as $course) {
            $this->upsertExam(
                "Prova Final — {$course->name}",
                ['course_id' => $course->id, 'node_id' => null],
                $course->name,
                $trainer
            );

            foreach (Node::where('course_id', $course->id)->orderBy('order')->get() as $node) {
                $this->upsertExam(
                    "Prova do Módulo — {$course->name} / {$node->name}",
                    ['course_id' => null, 'node_id' => $node->id],
                    $node->name,
                    $trainer
                );
            }
        }
    }

    private function upsertExam(string $name, array $link, string $topic, User $trainer): void
    {
        $exam = Exam::firstOrCreate(
            ['name' => $name],
            $link + [
                'description' => "Avaliação sobre {$topic}.",
                'created_by' => $trainer->id,
                'duration_minutes' => 30,
                'passing_score' => 75,
                'max_attempts' => 3,
                'is_active' => true,
            ]
        );

        // 4 questões x 25 pontos = 100; a posição da correta gira para não ficar sempre na mesma letra.
        $letters = ['A', 'B', 'C', 'D'];
        for ($i = 0; $i < 4; $i++) {
            $correct = $i % 4;
            $options = [];
            foreach ($letters as $index => $letter) {
                $options[$index] = $index === $correct
                    ? "Afirmativa correta sobre {$topic} (C)"
                    : "Afirmativa incorreta {$letter} sobre {$topic}";
            }

            ExamQuestion::firstOrCreate(
                ['exam_id' => $exam->id, 'question' => 'Curso 75' . ($i + 1) . " — {$topic}: qual afirmativa está correta?"],
                [
                    'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
                    'options' => $options,
                    'correct_answer' => $correct,
                    'score' => 25,
                ]
            );
        }
    }

    private function seedEnrollments(User $student, User $trainer, array $courses): void
    {
        // Curso gratuito: pagamento "free"; pago: cartão aprovado. "Curso 23" fica sem matrícula.
        $enrollments = [
            ['Curso 2', PaymentMethod::FREE, 0],
            ['Curso 11', PaymentMethod::CREDIT, 300],
        ];

        foreach ($enrollments as [$courseName, $method, $value]) {
            $course = $courses[$courseName];

            $payment = Payment::firstOrCreate(
                ['transaction_id' => "staging-seed-{$student->id}-{$course->id}"],
                [
                    'status' => PaymentStatus::APPROVED,
                    'payment_method' => $method,
                    'value_paid' => $value,
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                ]
            );

            DB::table('user_has_courses')->updateOrInsert(
                ['user_id' => $student->id, 'course_id' => $course->id],
                [
                    'vendor_id' => $trainer->id,
                    'payment_id' => $payment->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    /** @param Course[] $courses */
    private function seedTrail(User $trainer, array $courses): void
    {
        $trail = Trail::firstOrCreate(
            ['name' => 'Curso 76'],
            ['created_by' => $trainer->id, 'is_public' => true]
        );

        foreach ($courses as $index => $course) {
            DB::table('trail_has_courses')->updateOrInsert(
                ['trail_id' => $trail->id, 'course_id' => $course->id],
                ['order' => $index + 1]
            );
        }
    }
}
