<?php

namespace Service;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use App\Services\Implementation\Azure\AzureBlobDeleteService;
use App\Validators\Azure\AzureBlobDeleteValidator;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobDeleteServiceTest extends TestCase
{
    private const CONTAINER = 'mycontainer';
    private const CONTAINER_PUBLIC = 'mycontainer-public';

    private AzureBlobDeleteService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.container' => self::CONTAINER,
            'filesystems.disks.azure_public.container' => self::CONTAINER_PUBLIC,
        ]);
        Storage::fake('azure');
        Storage::fake('azure_public');

        $this->service = new AzureBlobDeleteService(new AzureBlobDeleteValidator());
    }

    #[Test]
    public function it_deletes_the_blob_at_the_path_resolved_from_the_full_url(): void
    {
        Storage::disk('azure')->put('lessons/1/video_2026-01-01.mp4', 'fake-content');

        $this->service->handler(AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/' . self::CONTAINER . '/blobs/lessons/1/video_2026-01-01.mp4',
        ]));

        Storage::disk('azure')->assertMissing('lessons/1/video_2026-01-01.mp4');
    }

    #[Test]
    public function it_resolves_nested_paths_such_as_lesson_attachments(): void
    {
        Storage::disk('azure')->put('lessons/5/lesson_attachments/file_2026-01-01.pdf', 'fake-content');

        $this->service->handler(AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/' . self::CONTAINER . '/blobs/lessons/5/lesson_attachments/file_2026-01-01.pdf',
        ]));

        Storage::disk('azure')->assertMissing('lessons/5/lesson_attachments/file_2026-01-01.pdf');
    }

    #[Test]
    public function it_does_not_delete_other_blobs(): void
    {
        Storage::disk('azure')->put('lessons/1/video_2026-01-01.mp4', 'fake-content');
        Storage::disk('azure')->put('lessons/2/video_2026-01-01.mp4', 'fake-content');

        $this->service->handler(AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/' . self::CONTAINER . '/blobs/lessons/1/video_2026-01-01.mp4',
        ]));

        Storage::disk('azure')->assertMissing('lessons/1/video_2026-01-01.mp4');
        Storage::disk('azure')->assertExists('lessons/2/video_2026-01-01.mp4');
    }

    #[Test]
    public function it_deletes_a_public_container_blob_from_the_public_disk(): void
    {
        Storage::disk('azure_public')->put('entities/1/logo_2026-01-01.png', 'fake-content');

        $this->service->handler(AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/' . self::CONTAINER_PUBLIC . '/blobs/entities/1/logo_2026-01-01.png',
        ]));

        Storage::disk('azure_public')->assertMissing('entities/1/logo_2026-01-01.png');
    }

    #[Test]
    public function it_does_not_touch_the_private_disk_when_deleting_a_public_blob(): void
    {
        Storage::disk('azure')->put('entities/1/logo_2026-01-01.png', 'fake-content');
        Storage::disk('azure_public')->put('entities/1/logo_2026-01-01.png', 'fake-content');

        $this->service->handler(AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/' . self::CONTAINER_PUBLIC . '/blobs/entities/1/logo_2026-01-01.png',
        ]));

        Storage::disk('azure_public')->assertMissing('entities/1/logo_2026-01-01.png');
        Storage::disk('azure')->assertExists('entities/1/logo_2026-01-01.png');
    }
}
