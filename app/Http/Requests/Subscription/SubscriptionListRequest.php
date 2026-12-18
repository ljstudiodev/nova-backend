<?php

namespace App\Http\Requests\Subscription;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Subscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class SubscriptionListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'subscriber_id',
        'publisher_id',
        'reason',
        'created_at',
        'updated_at'
    ];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Subscription::class);
    }

    protected function prepareForValidation(): void
    {
        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
            RoleNames::TRAINER->value,
        ])){
            $this->merge([
                'subscriber_id' => Auth::id()
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subscriber_id' => [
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
            'publisher_id' => [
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
            'reason' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    $values = is_array($value) ? $value : [$value];

                    foreach ($values as $v) {
                        if (!SubscriptionReasons::tryFrom($v)) {
                            $fail('The :attribute must be a subscription reason or an array of subscription reasons.');
                            return;
                        }
                    }
                }
            ],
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
                Rule::in(self::ORDER_COLUMNS)
            ],
            'orderDirection' => 'sometimes|nullable|in:ASC,DESC',
        ];
    }
}
