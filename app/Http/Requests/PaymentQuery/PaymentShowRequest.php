<?php

namespace App\Http\Requests\PaymentQuery;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class PaymentShowRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(PaymentRepositoryInterface $repository): bool
    {
        $payment = $repository->getPaymentById($this->route('id'));
        return $this->user()->can('show', $payment);
    }

    public function rules(): array{
        return [
            'key_create_authorization' => 'sometimes|string|exists:payments,key_create_authorization',
            'key_cancel' => 'sometimes|string|exists:payments,key_cancel',
        ];
    }

}
