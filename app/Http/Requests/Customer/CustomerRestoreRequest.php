<?php

namespace App\Http\Requests\Customer;

use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class CustomerRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(CustomerRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getCustomerByIdWithTrashed($this->route('id')));
    }
}
