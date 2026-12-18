<?php

namespace Tests\Unit\Job;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Jobs\AzureBlobWebhookTriggeredJob;
use App\Services\Contracts\Azure\AzureBlobWebhookServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobWebhookTriggeredJobTest extends TestCase
{

    private function makeDto(
        string  $eventType       = 'Microsoft.Storage.BlobCreated',
        string  $subject         = 'https://storage.blob.core.windows.net/container/lessons/1/video2024-01-01.mp4',
        string  $contentType     = 'video/mp4',
        int     $contentLength   = 204800,
        string  $origin          = 'lessons',
        int     $origin_id       = 1,
        ?string $origin_children = null,
        string  $input_alias     = 'video'
    ): AzureBlobWebhookServiceDTO {
        return new AzureBlobWebhookServiceDTO(
            eventType:       $eventType,
            subject:         $subject,
            contentType:     $contentType,
            contentLength:   $contentLength,
            origin:          $origin,
            origin_id:       $origin_id,
            origin_children: $origin_children,
            input_alias:     $input_alias
        );
    }


    #[Test]
    public function it_implements_should_queue(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new AzureBlobWebhookTriggeredJob($this->makeDto()));
    }

    #[Test]
    public function it_uses_dispatchable_trait(): void
    {
        $this->assertContains(
            Dispatchable::class,
            class_uses_recursive(AzureBlobWebhookTriggeredJob::class)
        );
    }

    #[Test]
    public function it_uses_interacts_with_queue_trait(): void
    {
        $this->assertContains(
            InteractsWithQueue::class,
            class_uses_recursive(AzureBlobWebhookTriggeredJob::class)
        );
    }

    #[Test]
    public function it_uses_serializes_models_trait(): void
    {
        $this->assertContains(
            SerializesModels::class,
            class_uses_recursive(AzureBlobWebhookTriggeredJob::class)
        );
    }

    #[Test]
    public function it_calls_service_handler_with_the_dto(): void
    {
        $dto     = $this->makeDto();
        $service = Mockery::mock(AzureBlobWebhookServiceInterface::class);

        $service->shouldReceive('handler')
            ->once()
            ->with($dto);

        (new AzureBlobWebhookTriggeredJob($dto))->handle($service);
    }

    #[Test]
    public function it_passes_blob_created_dto_to_service(): void
    {
        $dto     = $this->makeDto();
        $service = Mockery::mock(AzureBlobWebhookServiceInterface::class);

        $service->shouldReceive('handler')
            ->once()
            ->withArgs(function (AzureBlobWebhookServiceDTO $received) use ($dto): bool {
                return $received->eventType   === $dto->eventType
                    && $received->subject     === $dto->subject
                    && $received->origin      === $dto->origin
                    && $received->origin_id   === $dto->origin_id
                    && $received->input_alias === $dto->input_alias;
            });

        (new AzureBlobWebhookTriggeredJob($dto))->handle($service);
    }

    #[Test]
    public function it_passes_blob_deleted_dto_to_service(): void
    {
        $dto     = $this->makeDto(eventType: 'Microsoft.Storage.BlobDeleted');
        $service = Mockery::mock(AzureBlobWebhookServiceInterface::class);

        $service->shouldReceive('handler')
            ->once()
            ->withArgs(function (AzureBlobWebhookServiceDTO $received) use ($dto): bool {
                return $received->eventType === $dto->eventType;
            });

        (new AzureBlobWebhookTriggeredJob($dto))->handle($service);
    }

    #[Test]
    public function it_can_be_dispatched_to_the_queue(): void
    {
        Queue::fake();

        AzureBlobWebhookTriggeredJob::dispatch($this->makeDto());

        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class);
    }

    #[Test]
    public function it_is_dispatched_only_once_per_call(): void
    {
        Queue::fake();

        AzureBlobWebhookTriggeredJob::dispatch($this->makeDto());

        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class, 1);
    }

    #[Test]
    public function it_is_not_pushed_without_dispatch(): void
    {
        Queue::fake();

        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_carries_the_correct_dto_when_dispatched(): void
    {
        Queue::fake();

        $dto = $this->makeDto(origin: 'lessons', origin_id: 42, input_alias: 'thumbnail');

        AzureBlobWebhookTriggeredJob::dispatch($dto);

        Queue::assertPushed(
            AzureBlobWebhookTriggeredJob::class,
            function (AzureBlobWebhookTriggeredJob $job) use ($dto): bool {
                $reflection = new \ReflectionClass($job);
                $property   = $reflection->getProperty('dto');
                $jobDto = $property->getValue($job);

                return $jobDto->origin      === $dto->origin
                    && $jobDto->origin_id   === $dto->origin_id
                    && $jobDto->input_alias === $dto->input_alias;
            }
        );
    }
}
