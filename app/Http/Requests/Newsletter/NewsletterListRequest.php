<?php

namespace App\Http\Requests\Newsletter;

use App\Enums\RoleNames;
use App\Models\Newsletter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Tenant;
use App\Models\Customer;
use App\Policies\TenantPolicy;
use App\Policies\CustomerPolicy;

class NewsletterListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'id',
        'user_id',
        'title',
        'content',
        'image_path',
        'created_at',
        'updated_at',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Newsletter::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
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
            'subscriber_id' => 'required|integer|exists:users,id',
            'is_active' => 'sometimes|nullable|boolean',
            'tenant_id' => ['sometimes', 'nullable', 'integer', ExistsWithTrashedRule::make($this->user(), 'tenants', 'id', TenantPolicy::class, Tenant::class, $this->input('tenant_id'))],
            'customer_id' => ['sometimes', 'nullable', 'integer', ExistsWithTrashedRule::make($this->user(), 'customers', 'id', CustomerPolicy::class, Customer::class, $this->input('customer_id'))],
            'role' => ['sometimes','nullable','string', Rule::enum(RoleNames::class)],
            'title' => 'sometimes|nullable|string',
            'content' => 'sometimes|nullable|string',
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
            'orderColumn' => [
                'sometimes',
                'nullable',
                Rule::in(self::ORDER_COLUMNS)
            ],
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
        ];
    }

    protected function prepareForValidation(){
        if ($this->user()->hasRole(RoleNames::TRAINER->value)){
            $this->merge([
                'user_id' => $this->user()->id,
            ]);
        }

        if (!$this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])){
            $this->merge([
                'tenant_id' => $this->user()->tenant_id,
                'customer_id' => $this->user()->customer_id,
            ]);
        }

        $this->merge([
            'role' => $this->user()->roles->first()->name,
            'subscriber_id' => $this->user()->id,
        ]);
    }
}
