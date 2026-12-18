<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Representa o PaymentResponseDTO (resposta do gateway): dados de Pix,
     * boleto e cartao. O model Payment fica em PaymentResource.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transaction_id' => $this->transaction_id,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
            'api_request' => $this->api_request,
            'pix_qr_code_image' => $this->pix_qr_code_image,
            'pix_copy_paste' => $this->pix_copy_paste,
            'slip_bar_code' => $this->slip_bar_code,
            'slip_pdf_url' => $this->slip_pdf_url,
            'due_date' => $this->due_date,
            'card_brand' => $this->card_brand,
            'card_last_digits' => $this->card_last_digits,
            'installments' => $this->installments,
            'gateway_raw_response' => $this->gateway_raw_response,
        ];
    }
}
