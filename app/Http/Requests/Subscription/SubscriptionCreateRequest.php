<?php

namespace App\Http\Requests\Subscription;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Subscription;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class SubscriptionCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Subscription::class);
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
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('subscriber_id')),
                Rule::unique('subscriptions')
                    ->where(fn ($query) =>
                        $query->where('publisher_id', $this->publisher_id)
                    ),
                'different:publisher_id'
            ],
            'publisher_id' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('publisher_id')),
                Rule::unique('subscriptions')
                    ->where(fn ($query) =>
                        $query->where('subscriber_id', $this->subscriber_id)
                    ),
            ],
            'reason' => [
                'required',
                new Enum(SubscriptionReasons::class)
            ]
        ];
    }

    protected function prepareForValidation()
    {
        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
        ])){
            $this->merge([
                'subscriber_id' => Auth::id()
            ]);
        }

        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
        ])){
            $this->merge([
                'reason' => SubscriptionReasons::USER_FOLLOW->value
            ]);
        }
    }
}
