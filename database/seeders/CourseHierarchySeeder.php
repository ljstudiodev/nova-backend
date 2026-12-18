<?php

namespace Database\Seeders;

use App\Enums\TrainingTypes;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Seeder;

class CourseHierarchySeeder extends Seeder
{
    /**
     * Seed a hierarquia completa de cursos.
     *
     * Ordem de dependências:
     * 1. Training (depende de Entity)
     * 2. Course (depende de Training e User)
     * 3. Node (depende de Course)
     * 4. Lesson (depende de Node)
     */
    public function run(): void
    {
        $entity = Entity::first();
        $user = User::first();

        if (!$entity) {
            $this->command->error('✗ Entities must be seeded first!');
            return;
        }

        if (!$user) {
            $this->command->error('✗ Users must be seeded first!');
            return;
        }

        // Estrutura de cursos com toda a hierarquia
        $structure = $this->getCourseStructure();

        foreach ($structure as $trainingData) {
            $this->createTrainingWithHierarchy($trainingData, $entity, $user);
        }

        $this->command->info('✓ Trainings seeded: ' . Training::count());
        $this->command->info('✓ Courses seeded: ' . Course::count());
        $this->command->info('✓ Nodes seeded: ' . Node::count());
        $this->command->info('✓ Lessons seeded: ' . Lesson::count());
    }

    private function createTrainingWithHierarchy(array $trainingData, Entity $entity, User $user): void
    {
        // 1. Criar Training
        $training = Training::firstOrCreate(
            ['name' => $trainingData['name']],
            [
                'name' => $trainingData['name'],
                'training_type' => $trainingData['type'],
                'entity_id' => $entity->id,
            ]
        );

        // 2. Criar Courses para este Training
        foreach ($trainingData['courses'] as $courseData) {
            $course = Course::firstOrCreate(
                ['name' => $courseData['name'], 'training_id' => $training->id],
                [
                    'name' => $courseData['name'],
                    'training_id' => $training->id,
                    'course_dependency_id' => null,
                    'price' => $courseData['price'] ?? rand(50, 500),
                    'workload' => $courseData['workload'] ?? 10,
                    'created_by' => $user->id,
                    'instructor_id' => $user->id,
                    'supervisor_id' => $user->id,
                    'is_active' => true,
                ]
            );

            // Bancos já populados têm esses cursos como inativos (default da coluna)
            if (! $course->is_active) {
                $course->update(['is_active' => true]);
            }

            // 3. Criar Nodes para este Course
            foreach ($courseData['nodes'] as $nodeIndex => $nodeData) {
                $node = Node::firstOrCreate(
                    ['name' => $nodeData['name'], 'course_id' => $course->id],
                    [
                        'name' => $nodeData['name'],
                        'course_id' => $course->id,
                        'order' => $nodeIndex + 1,
                    ]
                );

                // 4. Criar Lessons para este Node
                foreach ($nodeData['lessons'] as $lessonIndex => $lessonData) {
                    Lesson::firstOrCreate(
                        ['name' => $lessonData['name'], 'node_id' => $node->id],
                        [
                            'name' => $lessonData['name'],
                            'node_id' => $node->id,
                            'video_path' => $lessonData['video'] ?? null,
                            'order' => $lessonIndex + 1,
                        ]
                    );
                }
            }
        }
    }

    private function getCourseStructure(): array
    {
        return [
            // Training do Programa 1
            [
                'name' => 'Curso 1',
                'type' => TrainingTypes::OPERATIONS->value,
                'courses' => [
                    [
                        'name' => 'Curso 2',
                        'price' => 200,
                        'nodes' => [
                            [
                                'name' => 'Curso 3',
                                'lessons' => [
                                    ['name' => 'Curso 4', 'video' => 'videos/exemplo-logica-01.mp4'],
                                    ['name' => 'Curso 5', 'video' => 'videos/exemplo-logica-02.mp4'],
                                    ['name' => 'Curso 6', 'video' => 'videos/exemplo-logica-03.mp4'],
                                    ['name' => 'Curso 7', 'video' => 'videos/exemplo-logica-04.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Algoritmos',
                                'lessons' => [
                                    ['name' => 'Curso 8', 'video' => 'videos/exemplo-algo-01.mp4'],
                                    ['name' => 'Curso 9', 'video' => 'videos/exemplo-algo-02.mp4'],
                                    ['name' => 'Curso 10', 'video' => 'videos/exemplo-algo-03.mp4'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Curso 11',
                        'price' => 300,
                        'nodes' => [
                            [
                                'name' => 'Curso 12',
                                'lessons' => [
                                    ['name' => 'Curso 13', 'video' => 'videos/exemplo-html-01.mp4'],
                                    ['name' => 'Curso 14', 'video' => 'videos/exemplo-css-01.mp4'],
                                    ['name' => 'Curso 15', 'video' => 'videos/exemplo-css-02.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Módulo 2',
                                'lessons' => [
                                    ['name' => 'Curso 16', 'video' => 'videos/exemplo-js-01.mp4'],
                                    ['name' => 'Curso 17', 'video' => 'videos/exemplo-js-02.mp4'],
                                    ['name' => 'Async/Await e Promises', 'video' => 'videos/exemplo-js-03.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Curso 18',
                                'lessons' => [
                                    ['name' => 'Curso 19', 'video' => 'videos/exemplo-react-01.mp4'],
                                    ['name' => 'Curso 20', 'video' => 'videos/exemplo-react-02.mp4'],
                                    ['name' => 'Curso 21', 'video' => 'videos/exemplo-react-03.mp4'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Training Comercial
            [
                'name' => 'Curso 22',
                'type' => TrainingTypes::COMMERCIAL->value,
                'courses' => [
                    [
                        'name' => 'Curso 23',
                        'price' => 150,
                        'nodes' => [
                            [
                                'name' => 'Curso 24',
                                'lessons' => [
                                    ['name' => 'Curso 25', 'video' => 'videos/vendas-01.mp4'],
                                    ['name' => 'Curso 26', 'video' => 'videos/vendas-02.mp4'],
                                    ['name' => 'Curso 27', 'video' => 'videos/vendas-03.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Curso 28',
                                'lessons' => [
                                    ['name' => 'Curso 29', 'video' => 'videos/neg-01.mp4'],
                                    ['name' => 'Curso 30', 'video' => 'videos/neg-02.mp4'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Training do Programa 2
            [
                'name' => 'Curso 31',
                'type' => TrainingTypes::TECHNICAL->value,
                'courses' => [
                    [
                        'name' => 'Curso 32',
                        'price' => 250,
                        'nodes' => [
                            [
                                'name' => 'Curso 33',
                                'lessons' => [
                                    ['name' => 'Curso 34', 'video' => 'videos/exemplo-redes-01.mp4'],
                                    ['name' => 'Aula 1', 'video' => 'videos/exemplo-redes-02.mp4'],
                                    ['name' => 'Curso 35', 'video' => 'videos/exemplo-redes-03.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Infraestrutura',
                                'lessons' => [
                                    ['name' => 'Curso 36', 'video' => 'videos/exemplo-infra-01.mp4'],
                                    ['name' => 'Curso 37', 'video' => 'videos/exemplo-infra-02.mp4'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Training Financeiro
            [
                'name' => 'Curso 38',
                'type' => TrainingTypes::FINANCIAL->value,
                'courses' => [
                    [
                        'name' => 'Curso 39',
                        'price' => 180,
                        'nodes' => [
                            [
                                'name' => 'Curso 40',
                                'lessons' => [
                                    ['name' => 'Curso 41', 'video' => 'videos/fin-01.mp4'],
                                    ['name' => 'DRE', 'video' => 'videos/fin-02.mp4'],
                                    ['name' => 'Curso 42', 'video' => 'videos/fin-03.mp4'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Training de Programa 4
            [
                'name' => 'Curso 43',
                'type' => TrainingTypes::MARKETING->value,
                'courses' => [
                    [
                        'name' => 'Curso 44',
                        'price' => 130,
                        'nodes' => [
                            [
                                'name' => 'Curso 45',
                                'lessons' => [
                                    ['name' => 'Curso 46', 'video' => 'videos/mkt-01.mp4'],
                                    ['name' => 'Curso 47', 'video' => 'videos/mkt-02.mp4'],
                                    ['name' => 'Analytics', 'video' => 'videos/mkt-03.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Curso 48',
                                'lessons' => [
                                    ['name' => 'Curso 49', 'video' => 'videos/social-01.mp4'],
                                    ['name' => 'Curso 50', 'video' => 'videos/social-02.mp4'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Training do Programa 5
            [
                'name' => 'Curso 51',
                'type' => TrainingTypes::COMMUNICATION->value,
                'courses' => [
                    [
                        'name' => 'Curso 52',
                        'price' => 100,
                        'nodes' => [
                            [
                                'name' => 'Curso 53',
                                'lessons' => [
                                    ['name' => 'Curso 54', 'video' => 'videos/com-01.mp4'],
                                    ['name' => 'Curso 55', 'video' => 'videos/com-02.mp4'],
                                ],
                            ],
                            [
                                'name' => 'Curso 56',
                                'lessons' => [
                                    ['name' => 'Curso 57', 'video' => 'videos/escrita-01.mp4'],
                                    ['name' => 'Curso 58', 'video' => 'videos/escrita-02.mp4'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
