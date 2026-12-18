<?php

namespace App\Http\Requests\UserProgress;

use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Models\UserProgress;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UserProgressShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(UserProgressRepositoryInterface $repository): bool
    {
        $userProgress = $repository->getUserProgressById($this->route('id'));
        return $this->user()->can('show', $userProgress);
    }
}
