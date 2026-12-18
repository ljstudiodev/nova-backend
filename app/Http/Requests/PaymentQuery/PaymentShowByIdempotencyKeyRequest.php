<?php

namespace App\Http\Requests\PaymentQuery;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class PaymentShowByIdempotencyKeyRequest extends FormRequest
{
    /**
     * A chave vem na URL: chave desconhecida dá 404 e a policy vale sobre o pagamento dono dela.
     */
    public function authorize(PaymentRepositoryInterface $repository): bool
    {
        $payment = $repository->getPaymentByIdempotencyKey($this->route('idempotency_key'));
        return $this->user()->can('show', $payment);
    }

    public function rules(): array{
        return [];
    }
}
