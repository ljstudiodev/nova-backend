<?php

namespace App\Http\Requests\PaymentCard;

use Illuminate\Foundation\Http\FormRequest;

class PaymentCaptureRequest extends FormRequest
{
    /**
     * Só Admin e Developer capturam: a regra depende apenas do papel e está no middleware da rota.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'value_paid' => ['required', 'integer', 'min:1'],
        ];
    }
}
