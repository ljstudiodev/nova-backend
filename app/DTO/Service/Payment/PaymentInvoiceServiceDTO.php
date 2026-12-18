<?php

namespace App\DTO\Service\Payment;

/**
 * Body de POST /dpm/payments-gwproxy/v2/payments/boleto (PaymentBoletoDTO).
 * Os comentários indicam o caminho no JSON. data.additional_data.split (marketplace) não é usado.
 */
readonly class PaymentInvoiceServiceDTO
{
    public function __construct(
        public ?string $idempotency_key, // idempotency_key
        public ?string $request_id, // request_id
        public ?int $amount, // data.amount
        public ?string $currency, // data.currency
        public ?string $payment_id, // data.payment.payment_id
        public ?string $payment_method, // data.payment.payment_method
        public ?string $order_id, // data.order.order_id
        public ?float $sales_tax, // data.order.sales_tax
        public ?string $product_type, // data.order.product_type
        public ?string $customer_first_name, // data.customer.first_name
        public ?string $customer_last_name, // data.customer.last_name
        public ?string $customer_name, // data.customer.name
        public ?string $customer_document_type, // data.customer.document_type
        public ?string $customer_document_number, // data.customer.document_number
        public ?string $customer_email, // data.customer.email
        public ?string $customer_phone_number, // data.customer.phone_number
        public ?string $billing_street, // data.customer.billing_address.street
        public ?string $billing_number, // data.customer.billing_address.number
        public ?string $billing_complement, // data.customer.billing_address.complement
        public ?string $billing_district, // data.customer.billing_address.district
        public ?string $billing_city, // data.customer.billing_address.city
        public ?string $billing_state, // data.customer.billing_address.state
        public ?string $billing_country, // data.customer.billing_address.country
        public ?string $billing_postal_code, // data.customer.billing_address.postal_code
        public ?string $our_number, // data.boleto.our_number
        public ?string $document_number, // data.boleto.document_number
        public ?string $expiration_date, // data.boleto.expiration_date
        public ?string $instructions, // data.boleto.instructions
        public ?string $provider, // data.boleto.provider
        public ?string $guarantor_name, // data.boleto.guarantor_name
        public ?string $guarantor_document_type, // data.boleto.guarantor_document_type
        public ?string $guarantor_document_number, // data.boleto.guarantor_document_number
    ){}

    public static function fromArray(array $data): self{
        return new self(
            idempotency_key: $data['idempotency_key'] ?? null,
            request_id: $data['request_id'] ?? null,
            amount: $data['amount'] ?? null,
            currency: $data['currency'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            order_id: $data['order_id'] ?? null,
            sales_tax: $data['sales_tax'] ?? null,
            product_type: $data['product_type'] ?? null,
            customer_first_name: $data['customer_first_name'] ?? null,
            customer_last_name: $data['customer_last_name'] ?? null,
            customer_name: $data['customer_name'] ?? null,
            customer_document_type: $data['customer_document_type'] ?? null,
            customer_document_number: $data['customer_document_number'] ?? null,
            customer_email: $data['customer_email'] ?? null,
            customer_phone_number: $data['customer_phone_number'] ?? null,
            billing_street: $data['billing_street'] ?? null,
            billing_number: $data['billing_number'] ?? null,
            billing_complement: $data['billing_complement'] ?? null,
            billing_district: $data['billing_district'] ?? null,
            billing_city: $data['billing_city'] ?? null,
            billing_state: $data['billing_state'] ?? null,
            billing_country: $data['billing_country'] ?? null,
            billing_postal_code: $data['billing_postal_code'] ?? null,
            our_number: $data['our_number'] ?? null,
            document_number: $data['document_number'] ?? null,
            expiration_date: $data['expiration_date'] ?? null,
            instructions: $data['instructions'] ?? null,
            provider: $data['provider'] ?? null,
            guarantor_name: $data['guarantor_name'] ?? null,
            guarantor_document_type: $data['guarantor_document_type'] ?? null,
            guarantor_document_number: $data['guarantor_document_number'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->idempotency_key,
            'request_id' => $this->request_id,
            'data' => [
                'amount' => $this->amount,
                'currency' => $this->currency,
                'payment' => [
                    'payment_id' => $this->payment_id,
                    'payment_method' => $this->payment_method,
                ],
                'order' => [
                    'order_id' => $this->order_id,
                    'sales_tax' => $this->sales_tax,
                    'product_type' => $this->product_type,
                ],
                'customer' => [
                    'first_name' => $this->customer_first_name,
                    'last_name' => $this->customer_last_name,
                    'name' => $this->customer_name,
                    'document_type' => $this->customer_document_type,
                    'document_number' => $this->customer_document_number,
                    'email' => $this->customer_email,
                    'phone_number' => $this->customer_phone_number,
                    'billing_address' => [
                        'street' => $this->billing_street,
                        'number' => $this->billing_number,
                        'complement' => $this->billing_complement,
                        'district' => $this->billing_district,
                        'city' => $this->billing_city,
                        'state' => $this->billing_state,
                        'country' => $this->billing_country,
                        'postal_code' => $this->billing_postal_code,
                    ],
                ],
                'boleto' => [
                    'our_number' => $this->our_number,
                    'document_number' => $this->document_number,
                    'expiration_date' => $this->expiration_date,
                    'instructions' => $this->instructions,
                    'provider' => $this->provider,
                    'guarantor_name' => $this->guarantor_name,
                    'guarantor_document_type' => $this->guarantor_document_type,
                    'guarantor_document_number' => $this->guarantor_document_number,
                ],
            ],
        ];
    }
}
