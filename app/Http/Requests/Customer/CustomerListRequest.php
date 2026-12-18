<?php

namespace App\Http\Requests\Customer;

use App\Enums\RoleNames;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CustomerListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'id',
        'tenant_id',
        'company_alias',
        'company_name',
        'company_doc',
        'phone',
        'site',
        'country_id',
        'state',
        'city',
        'zipcode',
        'address',
        'created_at',
        'updated_at',
    ];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Customer::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => [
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
            'company_alias' => 'sometimes|nullable|string',
            'company_name' => 'sometimes|nullable|string',
            'company_doc' => "sometimes|nullable|string",
            'phone' => 'sometimes|nullable|string',
            'site' => 'sometimes|nullable|string',
            'country_id' => [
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
            'state' => 'sometimes|nullable|string',
            'city' => 'sometimes|nullable|string',
            'zipcode' => 'sometimes|nullable|string',
            'address' => 'sometimes|nullable|string',
            'perPage' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if ($value === 'all') {
                        return;
                    }

                    if (filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value > 0) {
                        return;
                    }

                    $fail('The :attribute must be a positive integer or "all".');
                },
            ],
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
            'orderColumn' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(self::ORDER_COLUMNS)
            ],
            'orderDirection' => 'sometimes|nullable|in:ASC,DESC',
        ];
    }

    protected function prepareForValidation(){
        if (Auth::user()->hasRole(RoleNames::DIRECTOR->value)){
            $this->merge(['tenant_id' => Auth::user()->tenant_id]);
        }
    }
}
