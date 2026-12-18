<?php

namespace App\Http\Requests\Nfse;

use App\Enums\NfseStatus;
use App\Enums\RoleNames;
use App\Models\Nfse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class NfseListRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Nfse::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invoice_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'payment_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'status' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => NfseStatus::tryFrom($v) instanceof NfseStatus)
                    ){
                        return;
                    }

                    if (!is_array($value) && NfseStatus::tryFrom($value) instanceof NfseStatus) {
                        return;
                    }

                    $fail('The :attribute must be a nfse status or an array of nfse statuses.');
                }
            ],
            'user_id' => 'sometimes|nullable|integer',
        ];
    }

    protected function prepareForValidation()
    {
        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ])){
            $this->merge([
                'user_id' => Auth::id(),
            ]);
        }
    }
}
