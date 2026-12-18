<?php

namespace App\Rules;

use App\Enums\RoleNames;
use Closure;

class TenantHierarchyRule extends UserHierarchyRule
{
    /**
     * Admin: nunca tem tenant. Director, Manager, Trainer e Student: sempre. Developer: sem regra.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->shouldValidate()) {
            return;
        }

        $tenant = $this->finalValue('tenant_id');

        if (!empty($tenant) && !is_int($tenant)) {
            $fail('Tenant id is not an integer.');
            return;
        }

        $role = $this->finalRole();

        // Sem role nao ha o que validar aqui; o erro vem da regra do campo role.
        if (!$role) {
            return;
        }

        $valid = match ($role) {
            RoleNames::ADMIN->value => empty($tenant),
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value => !empty($tenant),
            default => true
        };

        if (!$valid) {
            $fail('Tenant Hierarchy rule validation failed.');
        }
    }
}
