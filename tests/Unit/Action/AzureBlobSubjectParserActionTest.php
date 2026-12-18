<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\AzureActions\AzureBlobSubjectParserAction;
use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobSubjectParserActionTest extends TestCase
{
    private string $container = 'mycontainer';
    private string $containerPublic = 'mycontainer-public';
    private AzureBlobSubjectParserAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'filesystems.disks.azure.container' => $this->container,
            'filesystems.disks.azure_public.container' => $this->containerPublic,
        ]);
        $this->action = new AzureBlobSubjectParserAction();
    }

    private function makeSubject(string $origin, int $originId, string $filename): string
    {
        return "/blobServices/default/containers/{$this->container}/blobs/{$origin}/{$originId}/{$filename}";
    }

    private function makePayload(string $subject, string $eventType = 'Microsoft.Storage.BlobCreated'): array
    {
        return [
            'eventType' => $eventType,
            'subject'   => $subject,
            'data'      => [
                'contentType'   => 'video/mp4',
                'contentLength' => 204800,
            ],
        ];
    }

    #[Test]
    public function it_returns_an_azure_blob_webhook_service_dto(): void
    {
        $result = $this->action->execute(
            $this->makePayload($this->makeSubject('lessons', 1, 'video2024-01-01.mp4'))
        );

        $this->assertInstanceOf(AzureBlobWebhookServiceDTO::class, $result);
    }

    #[Test]
    public function it_maps_event_type_content_type_and_content_length(): void
    {
        $payload = $this->makePayload($this->makeSubject('lessons', 42, 'video2024-01-15.mp4'));

        $dto = $this->action->execute($payload);

        $this->assertSame('Microsoft.Storage.BlobCreated', $dto->eventType);
        $this->assertSame($payload['subject'], $dto->subject);
        $this->assertSame('video/mp4', $dto->contentType);
        $this->assertSame(204800, $dto->contentLength);
    }

    #[Test]
    public function it_sets_content_length_to_null_when_event_data_does_not_carry_it(): void
    {
        $payload = $this->makePayload(
            $this->makeSubject('lessons', 1, 'video2024-01-01.mp4'),
            'Microsoft.Storage.BlobDeleted'
        );
        unset($payload['data']['contentLength']);

        $dto = $this->action->execute($payload);

        $this->assertNull($dto->contentLength);
        $this->assertSame('video/mp4', $dto->contentType);
    }

    #[Test]
    public function it_extracts_origin_from_subject(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('lessons', 7, 'file2023-06-01.mp4'))
        );

        $this->assertSame('lessons', $dto->origin);
    }

    #[Test]
    public function it_extracts_origin_id_from_subject(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('entities', 99, 'doc2024-03-20.pdf'))
        );

        $this->assertSame(99, $dto->origin_id);
    }

    #[Test]
    public function it_casts_origin_id_to_integer(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('tenants', 15, 'cover2025-01-01.png'))
        );

        $this->assertIsInt($dto->origin_id);
        $this->assertSame(15, $dto->origin_id);
    }

    #[Test]
    public function it_extracts_input_alias_stripping_date_suffix(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('lessons', 5, 'thumbnail2024-11-30.jpg'))
        );

        $this->assertSame('thumbnail', $dto->input_alias);
    }

    #[Test]
    public function it_strips_the_underscore_separator_before_the_date_from_input_alias(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('lessons', 5, 'thumbnail_2024-11-30.jpg'))
        );

        $this->assertSame('thumbnail', $dto->input_alias);
    }

    #[Test]
    public function it_returns_full_filename_as_input_alias_when_no_date_pattern(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('lessons', 3, 'nodate.jpg'))
        );

        $this->assertSame('nodate.jpg', $dto->input_alias);
    }

    #[Test]
    public function it_leaves_origin_children_null_when_subject_has_only_three_segments(): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject('lessons', 1, 'video2024-01-01.mp4'))
        );

        $this->assertNull($dto->origin_children);
    }

    #[Test]
    public function it_extracts_origin_children_and_filename_when_subject_has_four_segments(): void
    {
        $subject = "/blobServices/default/containers/{$this->container}/blobs/lessons/5/lesson_attachments/attachments_2024-01-01-10-00-00.pdf";

        $dto = $this->action->execute($this->makePayload($subject));

        $this->assertSame('lessons', $dto->origin);
        $this->assertSame(5, $dto->origin_id);
        $this->assertSame('lesson_attachments', $dto->origin_children);
        $this->assertSame('attachments', $dto->input_alias);
    }

    #[Test]
    public function it_parses_subject_from_the_public_container(): void
    {
        $subject = "/blobServices/default/containers/{$this->containerPublic}/blobs/entities/7/logo_2024-01-01-10-00-00.png";

        $dto = $this->action->execute($this->makePayload($subject));

        $this->assertSame('entities', $dto->origin);
        $this->assertSame(7, $dto->origin_id);
        $this->assertNull($dto->origin_children);
        $this->assertSame('logo', $dto->input_alias);
    }

    #[Test]
    public function it_parses_subject_from_the_private_container_when_public_is_also_configured(): void
    {
        $subject = "/blobServices/default/containers/{$this->container}/blobs/entities/7/logo_2024-01-01-10-00-00.png";

        $dto = $this->action->execute($this->makePayload($subject));

        $this->assertSame('entities', $dto->origin);
        $this->assertSame(7, $dto->origin_id);
    }

    #[Test]
    public function it_returns_null_fields_when_no_container_is_configured(): void
    {
        config([
            'filesystems.disks.azure.container' => null,
            'filesystems.disks.azure_public.container' => null,
        ]);

        $dto = $this->action->execute($this->makePayload($this->makeSubject('lessons', 1, 'video2024-01-01.mp4')));

        $this->assertNull($dto->origin);
        $this->assertNull($dto->origin_id);
    }

    #[Test]
    public function it_returns_null_fields_when_subject_does_not_contain_the_configured_container(): void
    {
        $dto = $this->action->execute($this->makePayload(
            'https://storage.blob.core.windows.net/some-other-container/lessons/5/video2024-01-01.mp4'
        ));

        $this->assertNull($dto->origin);
        $this->assertNull($dto->origin_id);
        $this->assertNull($dto->origin_children);
    }

    #[Test]
    public function it_returns_null_fields_when_blobs_segment_is_missing_after_container(): void
    {
        $dto = $this->action->execute($this->makePayload(
            "https://storage.blob.core.windows.net/{$this->container}/lessons/5/video2024-01-01.mp4"
        ));

        $this->assertNull($dto->origin);
        $this->assertNull($dto->origin_id);
        $this->assertNull($dto->origin_children);
    }

    #[Test]
    public function it_parses_the_subject_when_the_container_name_equals_an_earlier_path_segment(): void
    {
        // Container chamado "default", igual ao segmento de /blobServices/default/.
        config([
            'filesystems.disks.azure.container' => 'default',
            'filesystems.disks.azure_public.container' => null,
        ]);

        $dto = $this->action->execute($this->makePayload(
            '/blobServices/default/containers/default/blobs/lessons/5/video2024-01-01.mp4'
        ));

        $this->assertSame('lessons', $dto->origin);
        $this->assertSame(5, $dto->origin_id);
        $this->assertNull($dto->origin_children);
        $this->assertSame('video', $dto->input_alias);
    }

    #[Test]
    public function it_passes_through_blob_deleted_event_type(): void
    {
        $dto = $this->action->execute(
            $this->makePayload(
                $this->makeSubject('lessons', 1, 'video2024-01-01.mp4'),
                'Microsoft.Storage.BlobDeleted'
            )
        );

        $this->assertSame('Microsoft.Storage.BlobDeleted', $dto->eventType);
    }

    #[Test]
    #[DataProvider('mediaFilenames')]
    public function it_extracts_the_alias_of_course_and_tenant_media(string $origin, string $filename, string $expectedAlias): void
    {
        $dto = $this->action->execute(
            $this->makePayload($this->makeSubject($origin, 7, $filename))
        );

        $this->assertSame($origin, $dto->origin);
        $this->assertSame(7, $dto->origin_id);
        $this->assertNull($dto->origin_children);
        $this->assertSame($expectedAlias, $dto->input_alias);
    }

    public static function mediaFilenames(): array
    {
        return [
            'course video_intro (underscore)' => ['courses', 'video_intro_2026-01-01-10-00-00.mp4', 'video_intro'],
            'course thumbnail'               => ['courses', 'thumbnail_2026-01-01-10-00-00.png', 'thumbnail'],
            'tenant video_intro'             => ['tenants', 'video_intro_2026-01-01-10-00-00.mp4', 'video_intro'],
            'tenant icon'                    => ['tenants', 'icon_2026-01-01-10-00-00.ico', 'icon'],
        ];
    }
}
