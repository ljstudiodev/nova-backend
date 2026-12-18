<?php

namespace App\Http\Requests\User;

use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class UserProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(UserRepositoryInterface $repository): bool
    {
        $user = $repository->getUserById($this->route('id'));
        return $this->user()->can('profile', $user);
    }
}
