<?php

namespace App\Http\Requests\User;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Policies\UserAchievementPolicy;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class UserAchievementProgressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (new UserAchievementPolicy())->list($this->user());
    }

    public function rules(): array{
        return [
            'user_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id'))],
        ];
    }

    protected function prepareForValidation(){
        if ($this->user()->hasRole(RoleNames::STUDENT->value)){$this->merge(['user_id' => $this->user()->id]);}
    }
}
