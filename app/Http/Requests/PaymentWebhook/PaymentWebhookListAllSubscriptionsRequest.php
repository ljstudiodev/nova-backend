<?php

namespace App\Http\Requests\PaymentWebhook;

use App\Enums\Payment\PaymentWebhookEvent;
use App\Enums\RoleNames;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookListAllSubscriptionsRequest extends FormRequest
{
    /** As inscrições valem para a conta inteira na Getnet: só Admin e Developer. */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    public function rules(): array
    {
        return [
            'event_name' => ['required', 'string', Rule::enum(PaymentWebhookEvent::class)],
            'notification_id' => ['sometimes', 'string', 'uuid'],
            'payment_id' => ['sometimes', 'string', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in(['pending', 'success', 'failure'])],
            'start_date' => ['sometimes', 'date_format:Y-m-d'],
            'end_date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'sort' => ['sometimes', 'string'],
            'sort_type' => ['sometimes', 'string', Rule::in(['ASC', 'DESC'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'event_name' => $this->route('event_name'),
        ]);
    }
}
