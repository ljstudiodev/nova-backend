<?php

namespace Service;

use App\DTO\Service\EntityServiceDTO;
use App\DTO\Service\LessonServiceDTO;
use App\DTO\Service\NewsletterServiceDTO;
use App\DTO\Service\TenantServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Newsletter;
use App\Models\Tenant;
use App\Services\Contracts\EntityServiceInterface;
use App\Services\Contracts\LessonServiceInterface;
use App\Services\Contracts\NewsletterServiceInterface;
use App\Services\Contracts\TenantServiceInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

/**
 * remove_* = true no PATCH apaga o blob da mídia (AzureBlobDeleteJob) e deixa a
 * coluna para o webhook zerar. Cobre entities, tenants, newsletters e lessons.
 */
class MediaRemovalFlagsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.container' => 'container',
            'filesystems.disks.azure_public.container' => 'container-public',
        ]);
    }

    /** @return array<string, array{class-string<Model>, class-string, class-string, array<string,string>, array<string,mixed>}> */
    public static function tables(): array
    {
        return [
            'entities' => [Entity::class, EntityServiceInterface::class, EntityServiceDTO::class,
                ['remove_logo' => 'logo'], ['name' => 'Renamed entity']],
            'tenants' => [Tenant::class, TenantServiceInterface::class, TenantServiceDTO::class,
                ['remove_logo' => 'logo', 'remove_icon' => 'icon', 'remove_video_intro' => 'video_path'], ['name' => 'Renamed tenant']],
            'newsletters' => [Newsletter::class, NewsletterServiceInterface::class, NewsletterServiceDTO::class,
                ['remove_media' => 'media_path'], ['title' => 'Renamed newsletter']],
            'lessons' => [Lesson::class, LessonServiceInterface::class, LessonServiceDTO::class,
                ['remove_thumbnail' => 'thumbnail_path', 'remove_video' => 'video_path'], ['name' => 'Renamed lesson']],
        ];
    }

    /** Uma linha por flag: cada caso cria o seu próprio registro (evita colisão de unicidade nos factories). */
    public static function flags(): array
    {
        $rows = [];
        foreach (self::tables() as $table => [$modelClass, $serviceInterface, $dtoClass, $flagToColumn, $extra]) {
            foreach ($flagToColumn as $flag => $column) {
                $rows["{$table}: {$flag}"] = [$modelClass, $serviceInterface, $dtoClass, $flagToColumn, $extra, $flag];
            }
        }

        return $rows;
    }

    private function subject(Model $model, string $column, string $container = 'container'): string
    {
        return "/blobServices/default/containers/{$container}/blobs/{$model->getTable()}/1/{$column}_2026-01-01.png";
    }

    /** @param array<string,string> $flagToColumn */
    private function createWithMedia(string $modelClass, array $flagToColumn, string $container = 'container'): Model
    {
        $model = $modelClass::factory()->create();

        foreach ($flagToColumn as $column) {
            $model->{$column} = $this->subject($model, $column, $container);
        }
        $model->save();

        return $model->fresh();
    }

    /** @return array<int, array{blobPath:string, disk:string}> */
    private function pushedBlobs(): array
    {
        $pushed = [];
        Queue::assertPushed(AzureBlobDeleteJob::class, function (AzureBlobDeleteJob $job) use (&$pushed) {
            $dto = (new ReflectionProperty($job, 'dto'))->getValue($job);
            $pushed[] = ['blobPath' => $dto->blobPath, 'disk' => $dto->disk];

            return true;
        });

        return $pushed;
    }

    #[Test]
    #[DataProvider('flags')]
    public function each_flag_set_to_true_deletes_only_its_own_blob_and_keeps_the_column_for_the_webhook(
        string $modelClass,
        string $serviceInterface,
        string $dtoClass,
        array $flagToColumn,
        array $extra,
        string $flag
    ): void {
        $column = $flagToColumn[$flag];

        Queue::fake();
        $model = $this->createWithMedia($modelClass, $flagToColumn);
        $dto = $dtoClass::fromArray(array_merge($extra, [$flag => true]));

        app($serviceInterface)->update($dto, $model->id);

        $this->assertSame(
            [['blobPath' => "{$model->getTable()}/1/{$column}_2026-01-01.png", 'disk' => 'azure']],
            $this->pushedBlobs(),
            "{$flag} should delete exactly the {$column} blob"
        );

        $fresh = $model->fresh();
        foreach ($flagToColumn as $col) {
            $this->assertSame($model->{$col}, $fresh->{$col}, "{$col} must be left for the webhook to clear");
        }
        foreach ($extra as $field => $value) {
            $this->assertSame($value, $fresh->{$field});
        }
    }

    #[Test]
    #[DataProvider('tables')]
    public function all_flags_together_delete_every_blob(
        string $modelClass,
        string $serviceInterface,
        string $dtoClass,
        array $flagToColumn,
        array $extra
    ): void {
        Queue::fake();
        $model = $this->createWithMedia($modelClass, $flagToColumn);
        $dto = $dtoClass::fromArray(array_fill_keys(array_keys($flagToColumn), true));

        app($serviceInterface)->update($dto, $model->id);

        Queue::assertPushed(AzureBlobDeleteJob::class, count($flagToColumn));
    }

    #[Test]
    #[DataProvider('tables')]
    public function false_or_omitted_flags_delete_nothing(
        string $modelClass,
        string $serviceInterface,
        string $dtoClass,
        array $flagToColumn,
        array $extra
    ): void {
        Queue::fake();
        $model = $this->createWithMedia($modelClass, $flagToColumn);

        app($serviceInterface)->update($dtoClass::fromArray(array_merge($extra, array_fill_keys(array_keys($flagToColumn), false))), $model->id);
        app($serviceInterface)->update($dtoClass::fromArray($extra), $model->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    #[DataProvider('tables')]
    public function nothing_is_dispatched_when_there_is_no_media_saved(
        string $modelClass,
        string $serviceInterface,
        string $dtoClass,
        array $flagToColumn,
        array $extra
    ): void {
        Queue::fake();
        $model = $modelClass::factory()->create();
        foreach ($flagToColumn as $column) {
            $model->{$column} = null;
        }
        $model->save();

        app($serviceInterface)->update($dtoClass::fromArray(array_fill_keys(array_keys($flagToColumn), true)), $model->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    #[DataProvider('tables')]
    public function a_saved_value_that_is_not_a_known_blob_is_ignored(
        string $modelClass,
        string $serviceInterface,
        string $dtoClass,
        array $flagToColumn,
        array $extra
    ): void {
        Queue::fake();
        $model = $modelClass::factory()->create();
        foreach ($flagToColumn as $column) {
            $model->{$column} = 'https://elsewhere.example/file.png';
        }
        $model->save();

        app($serviceInterface)->update($dtoClass::fromArray(array_fill_keys(array_keys($flagToColumn), true)), $model->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
        foreach ($flagToColumn as $column) {
            $this->assertSame('https://elsewhere.example/file.png', $model->fresh()->{$column});
        }
    }
}
