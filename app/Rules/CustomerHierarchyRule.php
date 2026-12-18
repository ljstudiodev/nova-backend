<?php

namespace App\Rules;

use App\Enums\RoleNames;
use App\Models\Customer;
use Closure;

class CustomerHierarchyRule extends UserHierarchyRule
{
    /**
     * Admin e Director: nunca tem customer. Manager: sempre. Trainer e Student: opcional.
     * Developer: sem regra. Se houver customer e tenant, o customer precisa pertencer ao tenant.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->shouldValidate()) {
            return;
        }

        $customer = $this->finalValue('customer_id');

        if (!empty($customer) && !is_int($customer)) {
            $fail('Customer id is not an integer.');
            return;
        }

        $role = $this->finalRole();

        // Sem role nao ha o que validar aqui; o erro vem da regra do campo role.
        if (!$role) {
            return;
        }

        $valid = match ($role) {
            RoleNames::ADMIN->value,
            RoleNames::DIRECTOR->value => empty($customer),
            RoleNames::MANAGER->value => !empty($customer),
            default => true
        };

        if (!$valid) {
            $fail('Customer Hierarchy rule validation failed.');
            return;
        }

        $tenant = $this->finalValue('tenant_id');

        if (!empty($customer)) {
            // Developer fica sem regra, como diz o docblock da classe
            if (empty($tenant) && $role !== RoleNames::DEVELOPER->value) {
                $fail('The user has no tenant to match the customer.');
                return;
            }

            if (!empty($tenant) && is_int($tenant)) {
                $customerModel = Customer::withTrashed()->find($customer);

                if ($customerModel && (int) $customerModel->tenant_id !== $tenant) {
                    $fail('The customer does not belong to the user tenant.');
                }
            }
        }
    }
}
