<?php

namespace App\Http\Requests\Nfse;

use App\Enums\NfseStatus;
use Illuminate\Foundation\Http\FormRequest;

class NfseCanceledRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $secret = config('services.notaas.webhook_secret');

        return
            $this->header('X-Notaas-Signature') &&
            $secret &&
            hash_equals(
                'sha256=' . hash_hmac('sha256', $this->getContent(), (string) $secret),
                $this->header('X-Notaas-Signature')
            );
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'invoice_id' => $this->input('data.invoiceId'),
            'numeroNfse' => $this->input('data.numeroNfse'),
            'canceledAt' => $this->input('data.canceledAt'),
            'status' => $this->input('event'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => 'required|in:nfse.' . NfseStatus::CANCELED->value,
            'invoice_id' => 'required|exists:nfes,invoice_id',
            'numeroNfse' => 'required|string',
            'canceledAt' => 'required|date'
        ];
    }
}
