<?php

namespace Validator;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use App\Validators\Azure\AzureBlobDeleteValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobDeleteValidatorTest extends TestCase
{
    private AzureBlobDeleteValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.disks.azure.container' => 'mycontainer']);
        $this->validator = new AzureBlobDeleteValidator();
    }

    #[Test]
    public function it_passes_for_a_resolved_blob_path(): void
    {
        $dto = AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/mycontainer/blobs/lessons/1/video_2026-01-01.mp4',
        ]);

        $this->validator->validate($dto);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_throws_validation_exception_when_the_parsed_blob_path_is_empty(): void
    {
        $this->expectException(ValidationException::class);

        $dto = AzureBlobDeleteServiceDTO::fromArray(['blobPath' => '']);

        $this->validator->validate($dto);
    }

    #[Test]
    public function it_throws_validation_exception_with_the_required_message(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The blob path field is required.');

        $dto = AzureBlobDeleteServiceDTO::fromArray(['blobPath' => '']);

        $this->validator->validate($dto);
    }

    #[Test]
    public function it_throws_validation_exception_when_the_stored_url_does_not_match_the_configured_container(): void
    {
        $this->expectException(ValidationException::class);

        // simula um blobPath salvo antes de o container ser renomeado/trocado na config
        $dto = AzureBlobDeleteServiceDTO::fromArray([
            'blobPath' => '/blobServices/default/containers/old-container/blobs/lessons/1/video_2026-01-01.mp4',
        ]);

        $this->validator->validate($dto);
    }
}
