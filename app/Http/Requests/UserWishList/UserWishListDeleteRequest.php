<?php

namespace App\Http\Requests\UserWishList;

use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Models\UserWishList;
use App\Repositories\Contracts\User\UserWishListRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UserWishListDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(UserWishListRepositoryInterface $repository): bool
    {
        $userWishList = $repository->getWishListById($this->route('id'));
        return $this->user()->can('delete', $userWishList);
    }
}
