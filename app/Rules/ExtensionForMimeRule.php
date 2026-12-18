<?php

namespace App\Rules;

use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AllowedMimeTypes;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ExtensionForMimeRule implements ValidationRule
{
    private AzureSasGeneratorServiceDTO $dto;
    public function __construct(AzureSasGeneratorServiceDTO $dto){
        $this->dto = $dto;
    }
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->dto->mime){
            return;
        }

        if (!in_array($value, AllowedMimeTypes::getExtensionsForMime($this->dto->mime))) {
            $fail("Extension '{$value}' do not corresponds to type '{$this->dto->mime}'.");
        }
    }
}
