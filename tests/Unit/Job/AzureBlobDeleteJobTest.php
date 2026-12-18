<?php

namespace Tests\Unit\Job;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Services\Contracts\Azure\AzureBlobDeleteServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobDeleteJobTest extends TestCase
{
    private function makeDto(
        string $blobPath = 'https://storage.blob.core.windows.net/container/lessons/1/video_2026-01-01.mp4'
    ): AzureBlobDeleteServiceDTO {
        return new AzureBlobDeleteServiceDTO(blobPath: $blobPath, disk: 'azure');
    }

    #[Test]
    public function it_implements_should_queue(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new AzureBlobDeleteJob($this->makeDto()));
    }

    #[Test]
    public function it_uses_dispatchable_trait(): void
    {
        $this->assertContains(
            Dispatchable::class,
            class_uses_recursive(AzureBlobDeleteJob::class)
        );
    }

    #[Test]
    public function it_uses_interacts_with_queue_trait(): void
    {
        $this->assertContains(
            InteractsWithQueue::class,
            class_uses_recursive(AzureBlobDeleteJob::class)
        );
    }

    #[Test]
    public function it_uses_serializes_models_trait(): void
    {
        $this->assertContains(
            SerializesModels::class,
            class_uses_recursive(AzureBlobDeleteJob::class)
        );
    }

    #[Test]
    public function it_calls_service_handler_with_the_dto(): void
    {
        $dto = $this->makeDto();
        $service = Mockery::mock(AzureBlobDeleteServiceInterface::class);

        $service->shouldReceive('handler')
            ->once()
            ->with($dto);

        (new AzureBlobDeleteJob($dto))->handle($service);
    }

    #[Test]
    public function it_can_be_dispatched_to_the_queue(): void
    {
        Queue::fake();

        AzureBlobDeleteJob::dispatch($this->makeDto());

        Queue::assertPushed(AzureBlobDeleteJob::class, 1);
    }

    #[Test]
    public function it_carries_the_correct_dto_when_dispatched(): void
    {
        Queue::fake();

        $dto = $this->makeDto('https://storage.blob.core.windows.net/container/lessons/5/thumbnail_2026-01-01.jpg');

        AzureBlobDeleteJob::dispatch($dto);

        Queue::assertPushed(
            AzureBlobDeleteJob::class,
            function (AzureBlobDeleteJob $job) use ($dto): bool {
                $reflection = new \ReflectionClass($job);
                $property = $reflection->getProperty('dto');
                $jobDto = $property->getValue($job);

                return $jobDto->blobPath === $dto->blobPath;
            }
        );
    }
}
