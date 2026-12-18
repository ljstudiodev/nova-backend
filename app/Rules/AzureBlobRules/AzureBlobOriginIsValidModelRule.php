<?php

namespace App\Rules\AzureBlobRules;

use App\Enums\AzureBlobOriginRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

class AzureBlobOriginIsValidModelRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $origin = AzureBlobOriginRequest::tryFrom($value);

        if ($origin === null) {
            return;
        }

        if (!($this->resolveModel($origin) instanceof Model)) {
            $fail("Azure Blob Origin :attribute is not a valid model");
        }
    }

    protected function resolveModel(AzureBlobOriginRequest $origin): mixed
    {
        return $origin->getModelFromOrigin();
    }
}
