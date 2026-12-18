<?php

namespace App\Http\Requests\PaymentWebhook;

use App\Enums\Payment\PaymentWebhookEvent;
use App\Enums\RoleNames;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookSubscribeRequest extends FormRequest
{
    /** As inscrições valem para a conta inteira na Getnet: só Admin e Developer. */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    public function rules(): array
    {
        return [
            // sem events, inscreve a primeira leva; URL e credenciais vêm sempre da configuração
            'events' => ['sometimes', 'array', 'min:1'],
            'events.*' => ['required', 'string', Rule::enum(PaymentWebhookEvent::class)],
        ];
    }
}
