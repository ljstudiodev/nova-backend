<?php

namespace App\Http\Requests\Subscription;

use App\Enums\SubscriptionReasons;
use App\Models\Subscription;
use App\Rules\UniqueCompositeRule;
use App\Enums\RoleNames;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class SubscriptionUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', Subscription::class);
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
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('subscriber_id')),
                new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $this->route('id'))
            ],
            'publisher_id' => [
                'sometimes',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('publisher_id')),
                new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $this->route('id'))
            ],
            'reason' => [
                'sometimes',
                new Enum(SubscriptionReasons::class)
            ]
        ];
    }
}
