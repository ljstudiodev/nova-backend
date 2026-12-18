<?php

namespace DTO\Service;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobWebhookServiceDTOTest extends TestCase
{
    private function makeFlatArray(array $overrides = []): array
    {
        return array_merge([
            'eventType'       => 'Microsoft.Storage.BlobCreated',
            'subject'         => 'https://storage.blob.core.windows.net/mycontainer/lessons/1/video2024-01-01.mp4',
            'contentType'     => 'video/mp4',
            'contentLength'   => 204800,
            'origin'          => 'lessons',
            'origin_id'       => 1,
            'origin_children' => null,
            'input_alias'     => 'video',
        ], $overrides);
    }

    #[Test]
    public function it_creates_dto_directly_from_constructor(): void
    {
        $dto = new AzureBlobWebhookServiceDTO(
            eventType:       'Microsoft.Storage.BlobCreated',
            subject:         'some/subject/path',
            contentType:     'image/jpeg',
            contentLength:   1024,
            origin:          'lessons',
            origin_id:       10,
            origin_children: null,
            input_alias:     'thumbnail'
        );

        $this->assertSame('Microsoft.Storage.BlobCreated', $dto->eventType);
        $this->assertSame('some/subject/path', $dto->subject);
        $this->assertSame('image/jpeg', $dto->contentType);
        $this->assertSame(1024, $dto->contentLength);
        $this->assertSame('lessons', $dto->origin);
        $this->assertSame(10, $dto->origin_id);
        $this->assertNull($dto->origin_children);
        $this->assertSame('thumbnail', $dto->input_alias);
    }

    #[Test]
    public function it_creates_dto_with_nullable_fields_as_null(): void
    {
        $dto = new AzureBlobWebhookServiceDTO(
            eventType:       'Microsoft.Storage.BlobDeleted',
            subject:         'some/subject/path',
            contentType:     'application/octet-stream',
            contentLength:   0,
            origin:          null,
            origin_id:       null,
            origin_children: null,
            input_alias:     null
        );

        $this->assertNull($dto->origin);
        $this->assertNull($dto->origin_id);
        $this->assertNull($dto->origin_children);
        $this->assertNull($dto->input_alias);
    }

    #[Test]
    public function it_creates_dto_from_a_flat_pre_parsed_array(): void
    {
        $data = $this->makeFlatArray([
            'origin'          => 'lesson_attachments',
            'origin_id'       => 42,
            'origin_children' => 'lesson_attachments',
            'input_alias'     => 'attachments',
        ]);

        $dto = AzureBlobWebhookServiceDTO::fromArray($data);

        $this->assertSame($data['eventType'], $dto->eventType);
        $this->assertSame($data['subject'], $dto->subject);
        $this->assertSame($data['contentType'], $dto->contentType);
        $this->assertSame($data['contentLength'], $dto->contentLength);
        $this->assertSame($data['origin'], $dto->origin);
        $this->assertSame($data['origin_id'], $dto->origin_id);
        $this->assertSame($data['origin_children'], $dto->origin_children);
        $this->assertSame($data['input_alias'], $dto->input_alias);
    }

    #[Test]
    public function it_creates_dto_from_array_preserving_null_origin_fields(): void
    {
        $data = $this->makeFlatArray([
            'origin'          => null,
            'origin_id'       => null,
            'origin_children' => null,
            'input_alias'     => null,
        ]);

        $dto = AzureBlobWebhookServiceDTO::fromArray($data);

        $this->assertNull($dto->origin);
        $this->assertNull($dto->origin_id);
        $this->assertNull($dto->origin_children);
        $this->assertNull($dto->input_alias);
    }

    #[Test]
    public function it_creates_dto_with_null_content_length_from_constructor(): void
    {
        $dto = new AzureBlobWebhookServiceDTO(
            eventType:       'Microsoft.Storage.BlobDeleted',
            subject:         'some/subject',
            contentType:     'video/mp4',
            contentLength:   null,
            origin:          'lessons',
            origin_id:       1,
            origin_children: null,
            input_alias:     'video'
        );

        $this->assertNull($dto->contentLength);
    }

    #[Test]
    public function it_creates_dto_from_array_when_content_length_key_is_missing(): void
    {
        $data = $this->makeFlatArray();
        unset($data['contentLength']);

        $dto = AzureBlobWebhookServiceDTO::fromArray($data);

        $this->assertNull($dto->contentLength);
    }

    #[Test]
    public function it_creates_dto_from_array_when_content_length_is_null(): void
    {
        $dto = AzureBlobWebhookServiceDTO::fromArray($this->makeFlatArray(['contentLength' => null]));

        $this->assertNull($dto->contentLength);
    }

    #[Test]
    public function it_converts_to_array_preserving_null_content_length(): void
    {
        $dto = AzureBlobWebhookServiceDTO::fromArray($this->makeFlatArray(['contentLength' => null]));

        $result = $dto->toArray();

        $this->assertArrayHasKey('contentLength', $result);
        $this->assertNull($result['contentLength']);
    }

    #[Test]
    public function it_converts_to_array_with_all_expected_keys(): void
    {
        $dto = new AzureBlobWebhookServiceDTO(
            eventType:       'Microsoft.Storage.BlobCreated',
            subject:         'some/subject',
            contentType:     'video/mp4',
            contentLength:   512,
            origin:          'lessons',
            origin_id:       1,
            origin_children: null,
            input_alias:     'intro'
        );

        $result = $dto->toArray();

        $this->assertArrayHasKey('eventType', $result);
        $this->assertArrayHasKey('subject', $result);
        $this->assertArrayHasKey('contentType', $result);
        $this->assertArrayHasKey('contentLength', $result);
        $this->assertArrayHasKey('origin', $result);
        $this->assertArrayHasKey('origin_id', $result);
        $this->assertArrayHasKey('origin_children', $result);
        $this->assertArrayHasKey('input_alias', $result);
    }

    #[Test]
    public function it_converts_to_array_with_correct_values(): void
    {
        $dto = new AzureBlobWebhookServiceDTO(
            eventType:       'Microsoft.Storage.BlobCreated',
            subject:         'some/subject',
            contentType:     'video/mp4',
            contentLength:   512,
            origin:          'lessons',
            origin_id:       1,
            origin_children: 'lesson_attachments',
            input_alias:     'intro'
        );

        $result = $dto->toArray();

        $this->assertSame('Microsoft.Storage.BlobCreated', $result['eventType']);
        $this->assertSame('some/subject', $result['subject']);
        $this->assertSame('video/mp4', $result['contentType']);
        $this->assertSame(512, $result['contentLength']);
        $this->assertSame('lessons', $result['origin']);
        $this->assertSame(1, $result['origin_id']);
        $this->assertSame('lesson_attachments', $result['origin_children']);
        $this->assertSame('intro', $result['input_alias']);
    }

    #[Test]
    public function it_converts_to_array_preserving_null_fields(): void
    {
        $dto = new AzureBlobWebhookServiceDTO(
            eventType:       'Microsoft.Storage.BlobDeleted',
            subject:         'some/subject',
            contentType:     'application/octet-stream',
            contentLength:   0,
            origin:          null,
            origin_id:       null,
            origin_children: null,
            input_alias:     null
        );

        $result = $dto->toArray();

        $this->assertNull($result['origin']);
        $this->assertNull($result['origin_id']);
        $this->assertNull($result['origin_children']);
        $this->assertNull($result['input_alias']);
    }

    #[Test]
    public function from_array_and_to_array_produce_consistent_values(): void
    {
        $data = $this->makeFlatArray();

        $dto    = AzureBlobWebhookServiceDTO::fromArray($data);
        $result = $dto->toArray();

        $this->assertSame($dto->eventType, $result['eventType']);
        $this->assertSame($dto->subject, $result['subject']);
        $this->assertSame($dto->contentType, $result['contentType']);
        $this->assertSame($dto->contentLength, $result['contentLength']);
        $this->assertSame($dto->origin, $result['origin']);
        $this->assertSame($dto->origin_id, $result['origin_id']);
        $this->assertSame($dto->origin_children, $result['origin_children']);
        $this->assertSame($dto->input_alias, $result['input_alias']);
    }
}
