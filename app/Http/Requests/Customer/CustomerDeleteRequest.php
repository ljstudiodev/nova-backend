<?php

namespace App\Http\Requests\Customer;

use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class CustomerDeleteRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CustomerRepositoryInterface $repository): bool
    {
        $customer = $repository->getCustomerById($this->route('id'));
        return $this->user()->can('delete', $customer);
    }
}
