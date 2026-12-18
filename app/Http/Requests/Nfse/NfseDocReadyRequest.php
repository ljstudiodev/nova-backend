<?php

namespace App\Http\Requests\Nfse;

use App\Enums\NfseStatus;
use App\Rules\IsValidNfseEventValueRule;
use Illuminate\Foundation\Http\FormRequest;

class NfseDocReadyRequest extends FormRequest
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
            'xmlUrl' => $this->input('data.xmlUrl'),
            'pdfUrl' => $this->input('data.pdfUrl'),
            'cancelXmlUrl' => $this->input('data.cancelXmlUrl'),
            'cachedAt' => $this->input('data.cachedAt'),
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
            'status' => 'required|in:nfse.' . NfseStatus::DOC_READY->value,
            'invoice_id' => 'required|exists:nfes,invoice_id',
            'xmlUrl' => 'required|url',
            'pdfUrl' => 'required|url',
            'cancelXmlUrl' => 'required|url',
            'cachedAt' => 'required|date',
        ];
    }
}
