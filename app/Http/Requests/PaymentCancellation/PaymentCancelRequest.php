<?php

namespace App\Http\Requests\PaymentCancellation;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class PaymentCancelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(PaymentRepositoryInterface $repository): bool
    {
        $payment = $repository->getPaymentById($this->route('id'));
        return $this->user()->can('cancel', $payment);
    }
}
