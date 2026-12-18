<?php

namespace App\DTO\Response\Payment;

use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use Carbon\Carbon;

readonly class PaymentResponseDTO
{
    public function __construct(
        public ?int $id,
        public string $transaction_id,
        public PaymentMethod $payment_method,
        public PaymentStatus      $status,
        public ?PaymentApiRequest $api_request,
        public string             $name,
        public string             $doc,
        public int                $value_paid,
        public ?string            $pix_qr_code_image,
        public ?string            $pix_copy_paste,
        public ?string            $slip_bar_code,
        public ?string            $slip_pdf_url,
        public ?Carbon            $due_date,
        public ?PaymentCardBrand  $card_brand,
        public ?string            $card_last_digits,
        public ?string            $installments,
        public ?array             $gateway_raw_response,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            id: $data['id'] ?? null,
            transaction_id: $data['transaction_id'],
            payment_method: $data['payment_method'],
            status: $data['status'],
            api_request: $data['api_request'] ?? null,
            name: $data['name'],
            doc: $data['doc'],
            value_paid: $data['value_paid'],
            pix_qr_code_image: $data['pix_qr_code_image'] ?? null,
            pix_copy_paste: $data['pix_copy_paste'] ?? null,
            slip_bar_code: $data['slip_bar_code'] ?? null,
            slip_pdf_url: $data['slip_pdf_url'] ?? null,
            due_date: $data['due_date'] ?? null,
            card_brand: $data['card_brand'] ?? null,
            card_last_digits: $data['card_last_digits'] ?? null,
            installments: $data['installments'] ?? null,
            gateway_raw_response: $data['gateway_raw_response'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
            'api_request' => $this->api_request,
            'name' => $this->name,
            'doc' => $this->doc,
            'value_paid' => $this->value_paid,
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
