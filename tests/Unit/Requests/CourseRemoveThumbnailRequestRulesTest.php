<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Course\CourseUpdateRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseRemoveThumbnailRequestRulesTest extends TestCase
{
    private function validated(array $data): array
    {
        $user = User::factory()->create();
        $user->assignRole(RoleNames::ADMIN->value);
        $this->actingAs($user, 'api');

        $request = CourseUpdateRequest::create('/api/courses/1', 'PATCH', $data);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);
        $request->setValidator($this->app['validator']->make($data, $request->rules()));

        return $request->validated();
    }

    public static function booleans(): array
    {
        return [
            'true' => [true],
            'false' => [false],
            '1' => [1],
            '0' => [0],
            '"1"' => ['1'],
            '"0"' => ['0'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'string' => ['yes'],
            'array' => [['x']],
            'number' => [5],
            'null' => [null],
        ];
    }

    #[Test]
    #[DataProvider('booleans')]
    public function it_accepts_a_boolean_remove_thumbnail(mixed $value): void
    {
        $validated = $this->validated(['remove_thumbnail' => $value]);

        $this->assertArrayHasKey('remove_thumbnail', $validated);
    }

    #[Test]
    public function it_accepts_the_field_being_omitted(): void
    {
        $this->assertArrayNotHasKey('remove_thumbnail', $this->validated(['workload' => 3]));
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_rejects_a_non_boolean_remove_thumbnail(mixed $value): void
    {
        $this->expectException(ValidationException::class);

        $this->validated(['remove_thumbnail' => $value]);
    }

    #[Test]
    public function thumbnail_path_is_not_accepted_anymore_and_is_discarded(): void
    {
        $validated = $this->validated([
            'thumbnail_path' => '/blobServices/default/containers/c/blobs/courses/9/t.png',
            'workload' => 3,
        ]);

        $this->assertArrayNotHasKey('thumbnail_path', $validated);
        $this->assertSame(3, $validated['workload']);
    }

    #[Test]
    #[DataProvider('booleans')]
    public function it_accepts_a_boolean_remove_video_intro(mixed $value): void
    {
        $this->assertArrayHasKey('remove_video_intro', $this->validated(['remove_video_intro' => $value]));
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_rejects_a_non_boolean_remove_video_intro(mixed $value): void
    {
        $this->expectException(ValidationException::class);

        $this->validated(['remove_video_intro' => $value]);
    }

    #[Test]
    public function video_path_is_not_accepted_and_is_discarded(): void
    {
        $validated = $this->validated([
            'video_path' => '/blobServices/default/containers/c/blobs/courses/9/video_intro.mp4',
            'workload' => 3,
        ]);

        $this->assertArrayNotHasKey('video_path', $validated);
        $this->assertSame(3, $validated['workload']);
    }
}
