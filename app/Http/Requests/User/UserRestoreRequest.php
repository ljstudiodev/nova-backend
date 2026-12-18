<?php

namespace App\Http\Requests\User;

use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class UserRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(UserRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getUserByIdWithTrashed($this->route('id')));
    }
}
