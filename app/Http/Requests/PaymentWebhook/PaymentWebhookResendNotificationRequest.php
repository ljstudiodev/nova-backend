<?php

namespace App\Http\Requests\PaymentWebhook;

use App\Enums\Payment\PaymentWebhookEvent;
use App\Enums\RoleNames;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookResendNotificationRequest extends FormRequest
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
            'event_id' => ['required', 'string', 'uuid'],
            // payment_id da Getnet, o mesmo do transaction_id
            'payment_id' => ['required', 'string', 'uuid'],
            'status' => ['required', 'string'],
            'idempotency_key' => ['sometimes', 'string', 'uuid'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'event_name' => $this->route('event_name'),
            'event_id' => $this->route('event_id'),
        ]);
    }
}
