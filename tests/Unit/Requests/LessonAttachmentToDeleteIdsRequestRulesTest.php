<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Lesson\LessonUpdateRequest;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonAttachmentToDeleteIdsRequestRulesTest extends TestCase
{
    private function validated(Lesson $lesson, array $data): array
    {
        $user = User::factory()->create();
        $user->assignRole(RoleNames::ADMIN->value);
        $this->actingAs($user, 'api');

        $request = LessonUpdateRequest::create("/api/lessons/{$lesson->id}", 'PATCH', $data);
        $route = new Route('PATCH', 'api/lessons/{id}', []);
        $route->bind($request);
        $route->setParameter('id', $lesson->id);
        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);
        $request->setValidator($this->app['validator']->make($data, $request->rules()));

        return $request->validated();
    }

    private function attachment(Lesson $lesson): int
    {
        return $lesson->attachments()->create(['name' => 'a.pdf', 'file_path' => 'x/a.pdf'])->id;
    }

    #[Test]
    public function it_accepts_ids_of_the_lessons_own_attachments_null_or_omitted(): void
    {
        $lesson = Lesson::factory()->create();
        $id = $this->attachment($lesson);

        $this->assertSame([$id], $this->validated($lesson, ['attachment_to_delete_ids' => [$id]])['attachment_to_delete_ids']);
        $this->assertNull($this->validated($lesson, ['attachment_to_delete_ids' => null])['attachment_to_delete_ids']);
        $this->assertArrayNotHasKey('attachment_to_delete_ids', $this->validated($lesson, []));
    }

    #[Test]
    public function it_rejects_an_id_from_another_lesson(): void
    {
        $lesson = Lesson::factory()->create();
        $otherId = $this->attachment(Lesson::factory()->create());

        $this->expectException(ValidationException::class);

        $this->validated($lesson, ['attachment_to_delete_ids' => [$otherId]]);
    }

    #[Test]
    public function it_rejects_a_soft_deleted_attachment(): void
    {
        $lesson = Lesson::factory()->create();
        $attachment = $lesson->attachments()->create(['name' => 'a.pdf', 'file_path' => 'x/a.pdf']);
        $attachment->delete();

        $this->expectException(ValidationException::class);

        $this->validated($lesson, ['attachment_to_delete_ids' => [$attachment->id]]);
    }

    #[Test]
    public function it_rejects_a_non_array_a_non_integer_item_and_duplicates(): void
    {
        $lesson = Lesson::factory()->create();
        $id = $this->attachment($lesson);

        foreach (['abc', ['x'], [$id, $id]] as $invalid) {
            try {
                $this->validated($lesson, ['attachment_to_delete_ids' => $invalid]);
                $this->fail('Accepted: ' . json_encode($invalid));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
