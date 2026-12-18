<?php

namespace DTO\Service;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobDeleteServiceDTOTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'filesystems.disks.azure.container' => 'mycontainer',
            'filesystems.disks.azure_public.container' => 'mycontainer-public',
        ]);
    }

    private function makeFlatArray(array $overrides = []): array
    {
        return array_merge([
            'blobPath' => '/blobServices/default/containers/mycontainer/blobs/lessons/1/video_2026-01-01.mp4',
        ], $overrides);
    }

    #[Test]
    public function it_creates_dto_directly_from_constructor(): void
    {
        $dto = new AzureBlobDeleteServiceDTO(
            blobPath: '/blobServices/default/containers/mycontainer/blobs/entities/1/logo_2026-01-01.png',
            disk: 'azure'
        );

        $this->assertSame('/blobServices/default/containers/mycontainer/blobs/entities/1/logo_2026-01-01.png', $dto->blobPath);
    }

    #[Test]
    public function it_resolves_the_full_url_to_the_relative_container_path(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray());

        $this->assertSame('lessons/1/video_2026-01-01.mp4', $dto->blobPath);
    }

    #[Test]
    public function it_resolves_nested_paths_such_as_lesson_attachments(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray([
            'blobPath' => '/blobServices/default/containers/mycontainer/blobs/lessons/5/lesson_attachments/file_2026-01-01.pdf',
        ]));

        $this->assertSame('lessons/5/lesson_attachments/file_2026-01-01.pdf', $dto->blobPath);
    }

    #[Test]
    public function it_resolves_to_an_empty_path_when_the_container_segment_is_not_found(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray([
            'blobPath' => '/blobServices/default/containers/some-other-container/blobs/lessons/1/video_2026-01-01.mp4',
        ]));

        $this->assertSame('', $dto->blobPath);
    }

    #[Test]
    public function it_resolves_to_an_empty_path_when_blobs_segment_is_missing_after_container(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray([
            'blobPath' => 'https://storage.blob.core.windows.net/mycontainer/lessons/1/video_2026-01-01.mp4',
        ]));

        $this->assertSame('', $dto->blobPath);
    }

    #[Test]
    public function it_resolves_to_an_empty_path_when_the_configured_container_is_missing(): void
    {
        config(['filesystems.disks.azure.container' => null]);

        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray());

        $this->assertSame('', $dto->blobPath);
    }

    #[Test]
    public function it_resolves_the_private_disk_for_a_private_container_url(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray());

        $this->assertSame('azure', $dto->disk);
    }

    #[Test]
    public function it_resolves_the_public_disk_and_relative_path_for_a_public_container_url(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray([
            'blobPath' => '/blobServices/default/containers/mycontainer-public/blobs/entities/1/logo_2026-01-01.png',
        ]));

        $this->assertSame('azure_public', $dto->disk);
        $this->assertSame('entities/1/logo_2026-01-01.png', $dto->blobPath);
    }

    #[Test]
    public function it_falls_back_to_the_private_disk_with_empty_path_for_an_unknown_container(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray($this->makeFlatArray([
            'blobPath' => '/blobServices/default/containers/some-other-container/blobs/lessons/1/video_2026-01-01.mp4',
        ]));

        $this->assertSame('azure', $dto->disk);
        $this->assertSame('', $dto->blobPath);
    }

    #[Test]
    public function it_converts_to_array_with_all_expected_keys(): void
    {
        $dto = new AzureBlobDeleteServiceDTO(blobPath: 'some/blob/path', disk: 'azure');

        $result = $dto->toArray();

        $this->assertArrayHasKey('blobPath', $result);
        $this->assertArrayHasKey('disk', $result);
    }

    #[Test]
    public function it_converts_to_array_with_correct_values(): void
    {
        $dto = new AzureBlobDeleteServiceDTO(blobPath: 'some/blob/path', disk: 'azure');

        $result = $dto->toArray();

        $this->assertSame('some/blob/path', $result['blobPath']);
        $this->assertSame('azure', $result['disk']);
    }

    #[Test]
    public function from_array_and_to_array_produce_consistent_values(): void
    {
        $data = $this->makeFlatArray();

        $dto    = AzureBlobDeleteServiceDTO::fromArray($data);
        $result = $dto->toArray();

        $this->assertSame($dto->blobPath, $result['blobPath']);
        $this->assertSame($dto->disk, $result['disk']);
    }
}
