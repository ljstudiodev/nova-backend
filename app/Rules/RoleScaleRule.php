<?php

namespace App\Rules;

use App\Enums\RoleNames;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RoleScaleRule implements ValidationRule
{
    private User $user;
    private ?int $targetId;

    public function __construct(User $user, ?int $targetId = null){
        $this->user = $user;
        $this->targetId = $targetId;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $roleId = RoleNames::toArrayIdsWithNamesIndexed()[$value];

        if ($this->targetId === $this->user->id && $this->user->hasRole($value)) {
            return;
        }

        if (
            ($this->user->roles->first()->id >= $roleId && !$this->user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]))
            || ($this->user->roles->first()->id > $roleId && $this->user->hasRole(RoleNames::ADMIN->value))
        ){
            $fail('User cannot set this role');
        }
    }
}
