<?php

namespace App\Rules\AzureBlobRules;

use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AzureBlobInputAliasIsValidColumnRule implements ValidationRule
{
    public function __construct(protected ?string $modelString){}

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {

        $origin = AzureBlobOriginRequest::tryFrom($this->modelString);
        $alias  = AzureBlobDatabaseColumnAliases::tryFrom($value);

        if ($origin === null || $alias === null) {
            return;
        }

        $table       = $origin->getModelFromOrigin()->getTable();
        $tableColumn = $alias->getOriginalColumnName();

        if (!Schema::hasColumn($table, $tableColumn)) {
            $fail("Column '{$tableColumn}' does not exist in {$table}.");
        }
    }
}
