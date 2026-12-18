<?php

namespace App\Http\Requests\Certificate;

use Illuminate\Foundation\Http\FormRequest;

class CertificatePublicRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'certificate_hash' => 'required|exists:certificates,certificate_hash',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'certificate_hash' => $this->route('certificate_hash')
        ]);
    }
}
