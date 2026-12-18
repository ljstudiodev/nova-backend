<?php

namespace App\Services\Implementation\Azure;

use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\RulesToValidators\SasGeneratorRule;
use App\Services\Contracts\Azure\AzureBlobSasGeneratorServiceInterface;
use App\Validators\Azure\AzureSasGeneratorValidator;
use App\Validators\Azure\AzureSasOriginValidator;
use Illuminate\Support\Collection;

class AzureBlobSasGeneratorService implements AzureBlobSasGeneratorServiceInterface
{
    private AzureSasGeneratorValidator $sasGeneratorValidator;
    private AzureSasOriginValidator $sasOriginValidator;
    public function __construct(
        AzureSasGeneratorValidator $sasGeneratorValidator,
        AzureSasOriginValidator    $sasOriginValidator,
    )
    {
        $this->sasGeneratorValidator = $sasGeneratorValidator;
        $this->sasOriginValidator = $sasOriginValidator;
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return Collection
     */
    public function validateBeforeUploadAttachment(AzureSasGeneratorServiceDTO $dto): Collection
    {
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::UPLOAD_ATTACHMENT, $dto);

        $collection = collect();
        for ($i = 0; $i < $dto->quantity; $i++){
            $collection->push(app($dto->generator_action)->execute($dto));
        }
        return $collection;
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return AzureBlobSasResponseDTO
     */
    public function validateBeforeUploadVideo(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO
    {
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::UPLOAD_VIDEO, $dto);
        return app($dto->generator_action)->execute($dto);
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return AzureBlobSasResponseDTO
     */
    public function validateBeforeUploadVideoIntro(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO
    {
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::UPLOAD_VIDEO_INTRO, $dto);
        return app($dto->generator_action)->execute($dto);
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return AzureBlobSasResponseDTO
     */
    public function validateBeforeUploadImage(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO
    {
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::UPLOAD_IMAGE, $dto);
        return app($dto->generator_action)->execute($dto);
    }

    public function validateBeforeUploadIcon(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO{
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::UPLOAD_ICON, $dto);
        return app($dto->generator_action)->execute($dto);
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return AzureBlobSasResponseDTO
     */
    public function validateBeforeReadBlob(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO
    {
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::READ, $dto);
        return app($dto->generator_action)->execute($dto);
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return AzureBlobSasResponseDTO
     */
    public function validateBeforeDeleteBlob(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO
    {
        $this->sasOriginValidator->validate($dto);
        $this->sasGeneratorValidator->validate(SasGeneratorRule::DELETE, $dto);
        return app($dto->generator_action)->execute($dto);
    }
}
