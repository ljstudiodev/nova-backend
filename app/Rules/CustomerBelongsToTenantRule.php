<?php

namespace App\Rules;

use App\Models\Customer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CustomerBelongsToTenantRule implements ValidationRule
{
    public function __construct(private mixed $tenantId){}

    /**
     * O customer informado precisa pertencer ao tenant informado.
     * Tipo e existencia dos dois ficam por conta das regras de cada campo.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $customerId = filter_var($value, FILTER_VALIDATE_INT);
        $customer = $customerId ? Customer::withTrashed()->find($customerId) : null;

        if (!$customer) {
            return;
        }

        if ((int) $customer->tenant_id !== (int) $this->tenantId) {
            $fail('The customer does not belong to the informed tenant.');
        }
    }
}
