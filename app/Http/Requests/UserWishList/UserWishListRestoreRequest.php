<?php

namespace App\Http\Requests\UserWishList;

use App\Repositories\Contracts\User\UserWishListRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class UserWishListRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(UserWishListRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getWishListByIdWithTrashed($this->route('id')));
    }
}
