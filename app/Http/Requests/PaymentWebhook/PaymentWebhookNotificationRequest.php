<?php

namespace App\Http\Requests\PaymentWebhook;

use Illuminate\Foundation\Http\FormRequest;

/** Notificação enviada pela Getnet. A autenticação é o Basic Auth informado na inscrição. */
class PaymentWebhookNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = (string) config('services.getnet.webhook_user');
        $password = (string) config('services.getnet.webhook_password');

        // sem credenciais configuradas nada é aceito
        if ($user === '' || $password === '') {
            return false;
        }

        return hash_equals($user, (string) $this->getUser())
            && hash_equals($password, (string) $this->getPassword());
    }

    /** Só o payment_id é usado: o status vem da consulta. Eventos sem ele são aceitos e ignorados. */
    public function rules(): array
    {
        return [
            'payment_id' => ['sometimes', 'nullable', 'string', 'max:36'],
        ];
    }
}
