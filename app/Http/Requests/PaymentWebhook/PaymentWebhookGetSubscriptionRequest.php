<?php

namespace App\Http\Requests\PaymentWebhook;

use App\Enums\Payment\PaymentWebhookEvent;
use App\Enums\RoleNames;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookGetSubscriptionRequest extends FormRequest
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
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'event_name' => $this->route('event_name'),
        ]);
    }
}
