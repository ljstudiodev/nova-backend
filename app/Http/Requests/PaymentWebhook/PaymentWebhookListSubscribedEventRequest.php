<?php

namespace App\Http\Requests\PaymentWebhook;

use App\Enums\RoleNames;
use Illuminate\Foundation\Http\FormRequest;

class PaymentWebhookListSubscribedEventRequest extends FormRequest
{
    /** As inscrições valem para a conta inteira na Getnet: só Admin e Developer. */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    public function rules(): array
    {
        return [];
    }
}
