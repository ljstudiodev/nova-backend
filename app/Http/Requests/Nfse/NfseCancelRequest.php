<?php

namespace App\Http\Requests\Nfse;

use App\Models\Nfse;
use Illuminate\Foundation\Http\FormRequest;

class NfseCancelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('cancel', Nfse::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['invoice_id' => $this->route('invoice_id')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invoice_id' => 'required|string|exists:nfes,invoice_id',
        ];
    }
}
