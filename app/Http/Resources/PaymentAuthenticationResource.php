<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\DTO\Response\Payment\PaymentAuthenticationResponseDTO */
class PaymentAuthenticationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'md' => $this->md,
            'status' => $this->status->value,
            'tds_method_content' => $this->tds_method_content,
            'redirect_html_template' => $this->redirect_html_template,
            'acs_redirect_form' => $this->acs_redirect_form,
        ];
    }
}
