<?php

namespace Database\Seeders;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Group;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TrailsAndRelationsSeeder extends Seeder
{
    /**
     * Seed trails e relacionamentos many-to-many.
     *
     * Depende de: Users, Courses, Groups
     *
     * Relacionamentos:
     * - trail_has_courses (Trail -> Courses)
     * - user_has_courses (User -> Courses)
     * - user_has_groups (User -> Groups)
     */
    public function run(): void
    {
        $user = User::first();
        $courses = Course::all();
        $groups = Group::all();
        $students = User::whereHas('roles', fn($q) => $q->where('name', RoleNames::STUDENT->value))->get();

        if (!$user) {
            $this->command->error('✗ Users must be seeded first!');
            return;
        }

        if ($courses->isEmpty()) {
            $this->command->error('✗ Courses must be seeded first!');
            return;
        }

        // 1. Criar Trails
        $trails = $this->createTrails($user, $courses);

        // 2. Associar usuários a cursos
        $this->assignUsersToCourses($students, $courses);

        // 3. Associar usuários a grupos
        $this->assignUsersToGroups($students, $groups);

        $this->command->info('✓ Trails seeded: ' . Trail::count());
        $this->command->info('✓ User-Course relations: ' . DB::table('user_has_courses')->count());
        $this->command->info('✓ User-Group relations: ' . DB::table('user_has_groups')->count());
    }

    private function createTrails(User $creator, $courses): array
    {
        $trailsData = [
            [
                'name' => 'Curso 77',
                'course_names' => ['Curso 2', 'Curso 11'],
            ],
            [
                'name' => 'Curso 78',
                'course_names' => ['Curso 23'],
            ],
            [
                'name' => 'Curso 79',
                'course_names' => ['Curso 32'],
            ],
            [
                'name' => 'Curso 80',
                'course_names' => ['Curso 44', 'Curso 52'],
            ],
        ];

        $createdTrails = [];

        foreach ($trailsData as $trailData) {
            $trail = Trail::firstOrCreate(
                ['name' => $trailData['name']],
                [
                    'name' => $trailData['name'],
                    'created_by' => $creator->id,
                ]
            );

            // Associar cursos à trilha
            $courseIds = $courses
                ->whereIn('name', $trailData['course_names'])
                ->pluck('id')
                ->toArray();

            if (!empty($courseIds)) {
                foreach ($courseIds as $index => $courseId) {
                    // Nota: trail_has_courses não tem created_at/updated_at devido a bug na migration
                    DB::table('trail_has_courses')->insertOrIgnore([
                        'trail_id' => $trail->id,
                        'course_id' => $courseId,
                        'order' => $index + 1,
                    ]);
                }
            }

            $createdTrails[] = $trail;
        }

        return $createdTrails;
    }

    private function assignUsersToCourses($students, $courses): void
    {
        if ($students->isEmpty() || $courses->isEmpty()) {
            return;
        }

        // Cada estudante é inscrito em alguns cursos aleatórios
        foreach ($students as $student) {
            $randomCourses = $courses->random(min(3, $courses->count()));

            foreach ($randomCourses as $course) {
                DB::table('user_has_courses')->insertOrIgnore([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function assignUsersToGroups($students, $groups): void
    {
        if ($students->isEmpty() || $groups->isEmpty()) {
            return;
        }

        // Cada estudante é adicionado a 1-2 grupos aleatórios
        foreach ($students as $student) {
            $randomGroups = $groups->random(min(2, $groups->count()));

            foreach ($randomGroups as $group) {
                DB::table('user_has_groups')->insertOrIgnore([
                    'user_id' => $student->id,
                    'group_id' => $group->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
