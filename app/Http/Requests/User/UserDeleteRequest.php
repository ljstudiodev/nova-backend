<?php

namespace App\Http\Requests\User;

use App\Enums\RoleNames;
use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Rules\Base64ImageRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(UserRepositoryInterface $repository): bool
    {
        $user = $repository->getUserById($this->route('id'));
        return $this->user()->can('delete', $user);
    }
}
