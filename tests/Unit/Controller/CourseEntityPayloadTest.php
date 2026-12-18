<?php

namespace Controller;

use App\Models\Course;
use App\Models\Entity;
use App\Models\Training;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseEntityPayloadTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private function courseWithEntity(): array
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);

        return [$entity, Course::factory()->create(['training_id' => $training->id, 'is_active' => true])];
    }

    private function entityQueries(): int
    {
        return count(array_filter(
            DB::getQueryLog(),
            fn ($query) => str_contains($query["query"], 'from "entities"')
        ));
    }

    private function assertEntityPayload(Entity $entity, array $training): void
    {
        $this->assertSame($entity->id, $training['entity_id']);
        $this->assertSame([
            'id' => $entity->id,
            'name' => $entity->name,
            'logo_path' => 'https://testaccount.blob.core.windows.net/test-container-public/' . ltrim(\Illuminate\Support\Str::after($entity->logo, '/test-container-public/blobs/'), '/'),
            'dominant_color' => $entity->dominant_color,
            'secondary_color' => $entity->secondary_color,
        ], Arr::only($training['entity'], [
            'id', 'name', 'logo_path', 'dominant_color', 'secondary_color',
        ]));
    }

    #[Test]
    public function course_list_returns_training_entity_without_n_plus_one()
    {
        $user = $this->authenticatedUser();
        [$entity] = $this->courseWithEntity();
        Course::factory()->count(4)->create([
            'training_id' => Training::factory()->create(['entity_id' => $entity->id])->id,
            'is_active' => true,
        ]);

        DB::enableQueryLog();
        $response = $this->actingAs($user)->getJson('/api/courses/list?perPage=all', self::HEADERS);
        $entityQueriesWithFive = $this->entityQueries();

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(5, $json);
        foreach ($json as $course) {
            $this->assertEntityPayload($entity, $course['training']);
        }

        Course::factory()->count(5)->create([
            'training_id' => Training::factory()->create(['entity_id' => $entity->id])->id,
            'is_active' => true,
        ]);

        DB::flushQueryLog();
        $this->actingAs($user)->getJson('/api/courses/list?perPage=all', self::HEADERS)->assertSuccessful();
        $this->assertSame($entityQueriesWithFive, $this->entityQueries());
        $this->assertSame(1, $entityQueriesWithFive);
    }

    #[Test]
    public function course_show_returns_training_entity()
    {
        $user = $this->authenticatedUser();
        [$entity, $course] = $this->courseWithEntity();

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertEntityPayload($entity, $response->json()['data']['training']);
    }
}
