<?php

namespace App\Http\Requests\Customer;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CustomerShowRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CustomerRepositoryInterface $repository): bool
    {
        $customer = $repository->getCustomerById($this->route('id'));
        return $this->user()->can('show', $customer);
    }
}
