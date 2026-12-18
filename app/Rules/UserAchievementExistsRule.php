<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UserAchievementExistsRule implements ValidationRule
{
    public function __construct(private int $achievementId){}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = DB::table('user_has_achievements')
            ->where('user_id', $value)
            ->where('achievement_id', $this->achievementId)
            ->whereNull('deleted_at')
            ->exists();

        if (!$exists){
            $fail('The user does not have this achievement.');
        }
    }
}
