<?php

namespace App\DTO\Service\Payment;

/**
 * Body de POST /dpm/payments-gwproxy/v2/payments (Create - Authorize), um campo por propriedade.
 * Os comentários indicam o caminho no JSON; "obrigatório" vale quando o objeto pai é enviado.
 */
readonly class PaymentCreateAuthorizeServiceDTO
{
    public function __construct(
        // raiz do body
        public ?string $idempotency_key, // obrigatório
        public ?string $request_id,
        public ?string $order_id, // obrigatório

        // data
        public ?int $amount, // obrigatório; em centavos
        public ?string $currency, // BRL|ARS|CLP|USD|UYU|EUR|MXN
        public ?string $customer_id,

        // data.cashout
        public ?int $cashout_cashout_amount, // obrigatório

        // data.payment
        public ?string $payment_id,
        public ?string $payment_method, // obrigatório
        public ?bool $save_card_data,
        public ?string $transaction_type, // obrigatório
        public ?string $credentials_on_file_type,
        public ?string $transaction_id,
        public ?string $transaction_link_identifier,
        public ?int $number_installments, // obrigatório
        public ?string $soft_descriptor,
        public ?string $dynamic_mcc,
        public ?string $xid,
        public ?string $ucaf,
        public ?string $eci,
        public ?string $tdsdsxid,
        public ?string $tdsver,

        // data.payment.card
        public ?string $card_card_id,
        public ?string $card_number,
        public ?string $card_expiration_month,
        public ?string $card_expiration_year,
        public ?string $card_cardholder_name,
        public ?string $card_security_code,
        public ?string $card_brand,
        public ?string $card_number_token,
        public ?string $card_entry_mode, // chip|chip_contactless|manual|manual_with_pass|magnetic_stripe|magnetic_stripe_contactless|magnetic_stripe_fallback|card_on_file|recurring|magnetic_stripe_full|recurring_payment
        public ?string $card_seq_number,
        public ?string $card_pin_block,
        public ?string $card_pin_key_id,
        public ?string $card_ksn,
        public ?string $card_emv,
        public ?string $card_aid,
        public ?string $card_cardholder_verification_method,
        public ?string $card_aggregator, // siscard
        public ?string $card_track_1,
        public ?string $card_track_2,

        // data.payment.card.service_code
        public ?string $card_service_code_interchange, // international|national_only|not_available
        public ?bool $card_service_code_chip,
        public ?string $card_service_code_authorization_process, // normal_rules|by_issuer_online
        public ?string $card_service_code_pin_required, // required|not_required|when_feasible
        public ?string $card_service_code_range_of_services, // no_restrictions|goods_services|atm|cash

        // data.payment.card.encrypted_pan
        public ?string $card_encrypted_pan_ksn, // obrigatório
        public ?string $card_encrypted_pan_cryptogram, // obrigatório

        // data.payment.card.encrypted_track_1
        public ?string $card_encrypted_track_1_ksn, // obrigatório
        public ?string $card_encrypted_track_1_cryptogram, // obrigatório

        // data.payment.card.encrypted_track_2
        public ?string $card_encrypted_track_2_ksn, // obrigatório
        public ?string $card_encrypted_track_2_cryptogram, // obrigatório

        // data.payment.card.encrypted_service_code
        public ?string $card_encrypted_service_code_ksn, // obrigatório
        public ?string $card_encrypted_service_code_cryptogram, // obrigatório

        // data.payment.tokenization
        public ?string $tokenization_type,
        public ?string $tokenization_cryptogram,
        public ?string $tokenization_eci,
        public ?string $tokenization_requestor_id,

        // data.payment.wallet
        public ?string $wallet_type, // 01|02|10|55
        public ?string $wallet_id, // 000|101|102|103|216|217|327|BRL
        public ?string $wallet_merchant_id,
        public ?string $wallet_authorization_token,
        public ?string $wallet_tag, // GP|AP
        public ?string $wallet_capture_type, // 0|1|2|3|4
        public ?string $wallet_ticket_number,
        public ?string $wallet_capture_channel,
        public ?string $wallet_identification,
        public ?string $wallet_plans, // 01|02
        public ?string $wallet_sub_plan, // 01|02

        // data.payment.wallet.fund_transfer
        public ?string $wallet_fund_transfer_pay_action, // FT|FP|PP|BP

        // data.payment.wallet.fund_transfer.receiver
        public ?string $wallet_fund_transfer_receiver_account_number,
        public ?string $wallet_fund_transfer_receiver_account_type, // 00 a 08
        public ?string $wallet_fund_transfer_receiver_first_name,
        public ?string $wallet_fund_transfer_receiver_middle_name,
        public ?string $wallet_fund_transfer_receiver_last_name,
        public ?string $wallet_fund_transfer_receiver_addr_street,
        public ?string $wallet_fund_transfer_receiver_addr_city,
        public ?string $wallet_fund_transfer_receiver_addr_state,
        public ?string $wallet_fund_transfer_receiver_addr_country,
        public ?string $wallet_fund_transfer_receiver_addr_postal_code,
        public ?string $wallet_fund_transfer_receiver_nationality,
        public ?string $wallet_fund_transfer_receiver_phone,
        public ?string $wallet_fund_transfer_receiver_date_of_birth,
        public ?string $wallet_fund_transfer_receiver_id_type, // 00|01|02|03|04
        public ?string $wallet_fund_transfer_receiver_id_num,

        // data.payment.terminal
        public ?string $terminal_terminal_number,
        public ?string $terminal_logical_code,
        public ?string $terminal_serial_number,

        // data.sub_merchant
        public ?string $sub_merchant_identification_code, // obrigatório
        public ?string $sub_merchant_gateway_id,
        public ?string $sub_merchant_document_type, // obrigatório; CPF|CNPJ|PASSPORT_BR|DNI|CUIL|CUIT|PASSPORT_AR|RUT|CI|CURP|RFC
        public ?string $sub_merchant_document_number, // obrigatório
        public ?string $sub_merchant_address, // obrigatório
        public ?string $sub_merchant_city, // obrigatório
        public ?string $sub_merchant_state, // obrigatório
        public ?string $sub_merchant_postal_code,
        public ?string $sub_merchant_district,
        public ?string $sub_merchant_country_code,
        public ?string $sub_merchant_address_number,
        public ?string $sub_merchant_address_complement,

        // data.additional_data
        public ?string $url,
        public ?string $phone_number,
        public ?array $rates, // lista de {key*: string, value*: number}
        public ?array $regional_regulation_code, // lista de {code*: string, invoice: string}

        // data.additional_data.split
        public ?array $split_subseller_list_payment, // obrigatório; lista de {subseller_id, document_type, document_number, subseller_sale_amount: int, items: [{id*, description*, currency, amount*: int, transaction_rate_percent: number, transaction_rate_amount: int, payment_plan: int}]}

        // data.additional_data.device
        public ?string $device_ip_address, // obrigatório
        public ?string $device_device_id, // obrigatório
        public ?string $device_finger_print, // obrigatório

        // data.additional_data.customer
        public ?string $customer_document_type,
        public ?string $customer_document_number,
        public ?string $customer_email,
        public ?string $customer_name,
        public ?string $customer_phone_number,

        // data.additional_data.customer.billing_address
        public ?string $customer_billing_address_street,
        public ?string $customer_billing_address_number,
        public ?string $customer_billing_address_district,
        public ?string $customer_billing_address_city,
        public ?string $customer_billing_address_state,
        public ?string $customer_billing_address_country,
        public ?string $customer_billing_address_postal_code,
        public ?string $customer_billing_address_complement,
        public ?string $customer_billing_address_type, // RESIDENCIAL|INSTALACAO|CORRESPONDENCIA|FISCAL|COBRANCA

        // data.additional_data.customer.shippings
        public ?string $customer_shippings_address,
        public ?string $customer_shippings_street,
        public ?string $customer_shippings_number,
        public ?string $customer_shippings_district,
        public ?string $customer_shippings_city,
        public ?string $customer_shippings_country,
        public ?string $customer_shippings_postal_code,
        public ?string $customer_shippings_complement,
        public ?string $customer_shippings_type,

        // data.additional_data.order
        public ?array $order_items, // lista de {name, quantity, sku, price}, todos string

        // data.additional_data.installment
        public ?string $installment_quote_id,
        public ?string $installment_schema, // obrigatório
        public ?string $installment_type,
        public ?string $installment_code,
        public ?float $installment_number,

        // data.additional_data.airline
        public ?string $airline_boarding_fee,
        public ?string $airline_passenger_code,
        public ?string $airline_company_id,
        public ?string $airline_airline_code,
        public ?string $airline_travel_agency_code,
        public ?array $airline_ticket_number,

        // data.additional_data.dynamic_currency_conversion
        public ?string $dynamic_currency_conversion_currency,
        public ?float $dynamic_currency_conversion_amount,
        public ?float $dynamic_currency_conversion_conversion_rate,
        public ?string $dynamic_currency_conversion_date,
        public ?float $dynamic_currency_conversion_markup,

        // data.additional_data.dynamic_currency_conversion.source
        public ?string $dynamic_currency_conversion_source_id,
        public ?string $dynamic_currency_conversion_source_name,

        // data.additional_data.cross_border_data.consumer_data
        public ?string $cross_border_data_consumer_data_email, // obrigatório
        public ?string $cross_border_data_consumer_data_first_name, // obrigatório
        public ?string $cross_border_data_consumer_data_last_name, // obrigatório
        public ?string $cross_border_data_consumer_data_legal_name, // obrigatório
        public ?string $cross_border_data_consumer_data_document_number, // obrigatório
        public ?string $cross_border_data_consumer_data_type, // obrigatório; INDIVIDUAL|COMPANY
    ){}

    public static function fromArray(array $data): self{
        return new self(
            // raiz do body
            idempotency_key: $data['idempotency_key'] ?? null,
            request_id: $data['request_id'] ?? null,
            order_id: $data['order_id'] ?? null,

            // data
            amount: $data['amount'] ?? null,
            currency: $data['currency'] ?? null,
            customer_id: $data['customer_id'] ?? null,

            // data.cashout
            cashout_cashout_amount: $data['cashout_cashout_amount'] ?? null,

            // data.payment
            payment_id: $data['payment_id'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            save_card_data: $data['save_card_data'] ?? null,
            transaction_type: $data['transaction_type'] ?? null,
            credentials_on_file_type: $data['credentials_on_file_type'] ?? null,
            transaction_id: $data['transaction_id'] ?? null,
            transaction_link_identifier: $data['transaction_link_identifier'] ?? null,
            number_installments: $data['number_installments'] ?? null,
            soft_descriptor: $data['soft_descriptor'] ?? null,
            dynamic_mcc: $data['dynamic_mcc'] ?? null,
            xid: $data['xid'] ?? null,
            ucaf: $data['ucaf'] ?? null,
            eci: $data['eci'] ?? null,
            tdsdsxid: $data['tdsdsxid'] ?? null,
            tdsver: $data['tdsver'] ?? null,

            // data.payment.card
            card_card_id: $data['card_card_id'] ?? null,
            card_number: $data['card_number'] ?? null,
            card_expiration_month: $data['card_expiration_month'] ?? null,
            card_expiration_year: $data['card_expiration_year'] ?? null,
            card_cardholder_name: $data['card_cardholder_name'] ?? null,
            card_security_code: $data['card_security_code'] ?? null,
            card_brand: $data['card_brand'] ?? null,
            card_number_token: $data['card_number_token'] ?? null,
            card_entry_mode: $data['card_entry_mode'] ?? null,
            card_seq_number: $data['card_seq_number'] ?? null,
            card_pin_block: $data['card_pin_block'] ?? null,
            card_pin_key_id: $data['card_pin_key_id'] ?? null,
            card_ksn: $data['card_ksn'] ?? null,
            card_emv: $data['card_emv'] ?? null,
            card_aid: $data['card_aid'] ?? null,
            card_cardholder_verification_method: $data['card_cardholder_verification_method'] ?? null,
            card_aggregator: $data['card_aggregator'] ?? null,
            card_track_1: $data['card_track_1'] ?? null,
            card_track_2: $data['card_track_2'] ?? null,

            // data.payment.card.service_code
            card_service_code_interchange: $data['card_service_code_interchange'] ?? null,
            card_service_code_chip: $data['card_service_code_chip'] ?? null,
            card_service_code_authorization_process: $data['card_service_code_authorization_process'] ?? null,
            card_service_code_pin_required: $data['card_service_code_pin_required'] ?? null,
            card_service_code_range_of_services: $data['card_service_code_range_of_services'] ?? null,

            // data.payment.card.encrypted_pan
            card_encrypted_pan_ksn: $data['card_encrypted_pan_ksn'] ?? null,
            card_encrypted_pan_cryptogram: $data['card_encrypted_pan_cryptogram'] ?? null,

            // data.payment.card.encrypted_track_1
            card_encrypted_track_1_ksn: $data['card_encrypted_track_1_ksn'] ?? null,
            card_encrypted_track_1_cryptogram: $data['card_encrypted_track_1_cryptogram'] ?? null,

            // data.payment.card.encrypted_track_2
            card_encrypted_track_2_ksn: $data['card_encrypted_track_2_ksn'] ?? null,
            card_encrypted_track_2_cryptogram: $data['card_encrypted_track_2_cryptogram'] ?? null,

            // data.payment.card.encrypted_service_code
            card_encrypted_service_code_ksn: $data['card_encrypted_service_code_ksn'] ?? null,
            card_encrypted_service_code_cryptogram: $data['card_encrypted_service_code_cryptogram'] ?? null,

            // data.payment.tokenization
            tokenization_type: $data['tokenization_type'] ?? null,
            tokenization_cryptogram: $data['tokenization_cryptogram'] ?? null,
            tokenization_eci: $data['tokenization_eci'] ?? null,
            tokenization_requestor_id: $data['tokenization_requestor_id'] ?? null,

            // data.payment.wallet
            wallet_type: $data['wallet_type'] ?? null,
            wallet_id: $data['wallet_id'] ?? null,
            wallet_merchant_id: $data['wallet_merchant_id'] ?? null,
            wallet_authorization_token: $data['wallet_authorization_token'] ?? null,
            wallet_tag: $data['wallet_tag'] ?? null,
            wallet_capture_type: $data['wallet_capture_type'] ?? null,
            wallet_ticket_number: $data['wallet_ticket_number'] ?? null,
            wallet_capture_channel: $data['wallet_capture_channel'] ?? null,
            wallet_identification: $data['wallet_identification'] ?? null,
            wallet_plans: $data['wallet_plans'] ?? null,
            wallet_sub_plan: $data['wallet_sub_plan'] ?? null,

            // data.payment.wallet.fund_transfer
            wallet_fund_transfer_pay_action: $data['wallet_fund_transfer_pay_action'] ?? null,

            // data.payment.wallet.fund_transfer.receiver
            wallet_fund_transfer_receiver_account_number: $data['wallet_fund_transfer_receiver_account_number'] ?? null,
            wallet_fund_transfer_receiver_account_type: $data['wallet_fund_transfer_receiver_account_type'] ?? null,
            wallet_fund_transfer_receiver_first_name: $data['wallet_fund_transfer_receiver_first_name'] ?? null,
            wallet_fund_transfer_receiver_middle_name: $data['wallet_fund_transfer_receiver_middle_name'] ?? null,
            wallet_fund_transfer_receiver_last_name: $data['wallet_fund_transfer_receiver_last_name'] ?? null,
            wallet_fund_transfer_receiver_addr_street: $data['wallet_fund_transfer_receiver_addr_street'] ?? null,
            wallet_fund_transfer_receiver_addr_city: $data['wallet_fund_transfer_receiver_addr_city'] ?? null,
            wallet_fund_transfer_receiver_addr_state: $data['wallet_fund_transfer_receiver_addr_state'] ?? null,
            wallet_fund_transfer_receiver_addr_country: $data['wallet_fund_transfer_receiver_addr_country'] ?? null,
            wallet_fund_transfer_receiver_addr_postal_code: $data['wallet_fund_transfer_receiver_addr_postal_code'] ?? null,
            wallet_fund_transfer_receiver_nationality: $data['wallet_fund_transfer_receiver_nationality'] ?? null,
            wallet_fund_transfer_receiver_phone: $data['wallet_fund_transfer_receiver_phone'] ?? null,
            wallet_fund_transfer_receiver_date_of_birth: $data['wallet_fund_transfer_receiver_date_of_birth'] ?? null,
            wallet_fund_transfer_receiver_id_type: $data['wallet_fund_transfer_receiver_id_type'] ?? null,
            wallet_fund_transfer_receiver_id_num: $data['wallet_fund_transfer_receiver_id_num'] ?? null,

            // data.payment.terminal
            terminal_terminal_number: $data['terminal_terminal_number'] ?? null,
            terminal_logical_code: $data['terminal_logical_code'] ?? null,
            terminal_serial_number: $data['terminal_serial_number'] ?? null,

            // data.sub_merchant
            sub_merchant_identification_code: $data['sub_merchant_identification_code'] ?? null,
            sub_merchant_gateway_id: $data['sub_merchant_gateway_id'] ?? null,
            sub_merchant_document_type: $data['sub_merchant_document_type'] ?? null,
            sub_merchant_document_number: $data['sub_merchant_document_number'] ?? null,
            sub_merchant_address: $data['sub_merchant_address'] ?? null,
            sub_merchant_city: $data['sub_merchant_city'] ?? null,
            sub_merchant_state: $data['sub_merchant_state'] ?? null,
            sub_merchant_postal_code: $data['sub_merchant_postal_code'] ?? null,
            sub_merchant_district: $data['sub_merchant_district'] ?? null,
            sub_merchant_country_code: $data['sub_merchant_country_code'] ?? null,
            sub_merchant_address_number: $data['sub_merchant_address_number'] ?? null,
            sub_merchant_address_complement: $data['sub_merchant_address_complement'] ?? null,

            // data.additional_data
            url: $data['url'] ?? null,
            phone_number: $data['phone_number'] ?? null,
            rates: $data['rates'] ?? null,
            regional_regulation_code: $data['regional_regulation_code'] ?? null,

            // data.additional_data.split
            split_subseller_list_payment: $data['split_subseller_list_payment'] ?? null,

            // data.additional_data.device
            device_ip_address: $data['device_ip_address'] ?? null,
            device_device_id: $data['device_device_id'] ?? null,
            device_finger_print: $data['device_finger_print'] ?? null,

            // data.additional_data.customer
            customer_document_type: $data['customer_document_type'] ?? null,
            customer_document_number: $data['customer_document_number'] ?? null,
            customer_email: $data['customer_email'] ?? null,
            customer_name: $data['customer_name'] ?? null,
            customer_phone_number: $data['customer_phone_number'] ?? null,

            // data.additional_data.customer.billing_address
            customer_billing_address_street: $data['customer_billing_address_street'] ?? null,
            customer_billing_address_number: $data['customer_billing_address_number'] ?? null,
            customer_billing_address_district: $data['customer_billing_address_district'] ?? null,
            customer_billing_address_city: $data['customer_billing_address_city'] ?? null,
            customer_billing_address_state: $data['customer_billing_address_state'] ?? null,
            customer_billing_address_country: $data['customer_billing_address_country'] ?? null,
            customer_billing_address_postal_code: $data['customer_billing_address_postal_code'] ?? null,
            customer_billing_address_complement: $data['customer_billing_address_complement'] ?? null,
            customer_billing_address_type: $data['customer_billing_address_type'] ?? null,

            // data.additional_data.customer.shippings
            customer_shippings_address: $data['customer_shippings_address'] ?? null,
            customer_shippings_street: $data['customer_shippings_street'] ?? null,
            customer_shippings_number: $data['customer_shippings_number'] ?? null,
            customer_shippings_district: $data['customer_shippings_district'] ?? null,
            customer_shippings_city: $data['customer_shippings_city'] ?? null,
            customer_shippings_country: $data['customer_shippings_country'] ?? null,
            customer_shippings_postal_code: $data['customer_shippings_postal_code'] ?? null,
            customer_shippings_complement: $data['customer_shippings_complement'] ?? null,
            customer_shippings_type: $data['customer_shippings_type'] ?? null,

            // data.additional_data.order
            order_items: $data['order_items'] ?? null,

            // data.additional_data.installment
            installment_quote_id: $data['installment_quote_id'] ?? null,
            installment_schema: $data['installment_schema'] ?? null,
            installment_type: $data['installment_type'] ?? null,
            installment_code: $data['installment_code'] ?? null,
            installment_number: $data['installment_number'] ?? null,

            // data.additional_data.airline
            airline_boarding_fee: $data['airline_boarding_fee'] ?? null,
            airline_passenger_code: $data['airline_passenger_code'] ?? null,
            airline_company_id: $data['airline_company_id'] ?? null,
            airline_airline_code: $data['airline_airline_code'] ?? null,
            airline_travel_agency_code: $data['airline_travel_agency_code'] ?? null,
            airline_ticket_number: $data['airline_ticket_number'] ?? null,

            // data.additional_data.dynamic_currency_conversion
            dynamic_currency_conversion_currency: $data['dynamic_currency_conversion_currency'] ?? null,
            dynamic_currency_conversion_amount: $data['dynamic_currency_conversion_amount'] ?? null,
            dynamic_currency_conversion_conversion_rate: $data['dynamic_currency_conversion_conversion_rate'] ?? null,
            dynamic_currency_conversion_date: $data['dynamic_currency_conversion_date'] ?? null,
            dynamic_currency_conversion_markup: $data['dynamic_currency_conversion_markup'] ?? null,

            // data.additional_data.dynamic_currency_conversion.source
            dynamic_currency_conversion_source_id: $data['dynamic_currency_conversion_source_id'] ?? null,
            dynamic_currency_conversion_source_name: $data['dynamic_currency_conversion_source_name'] ?? null,

            // data.additional_data.cross_border_data.consumer_data
            cross_border_data_consumer_data_email: $data['cross_border_data_consumer_data_email'] ?? null,
            cross_border_data_consumer_data_first_name: $data['cross_border_data_consumer_data_first_name'] ?? null,
            cross_border_data_consumer_data_last_name: $data['cross_border_data_consumer_data_last_name'] ?? null,
            cross_border_data_consumer_data_legal_name: $data['cross_border_data_consumer_data_legal_name'] ?? null,
            cross_border_data_consumer_data_document_number: $data['cross_border_data_consumer_data_document_number'] ?? null,
            cross_border_data_consumer_data_type: $data['cross_border_data_consumer_data_type'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->idempotency_key,
            'request_id' => $this->request_id,
            'order_id' => $this->order_id,
            'data' => [
                'amount' => $this->amount,
                'currency' => $this->currency,
                'customer_id' => $this->customer_id,
                'cashout' => [
                    'cashout_amount' => $this->cashout_cashout_amount,
                ],
                'payment' => [
                    'payment_id' => $this->payment_id,
                    'payment_method' => $this->payment_method,
                    'save_card_data' => $this->save_card_data,
                    'transaction_type' => $this->transaction_type,
                    'credentials_on_file_type' => $this->credentials_on_file_type,
                    'transaction_id' => $this->transaction_id,
                    'transaction_link_identifier' => $this->transaction_link_identifier,
                    'number_installments' => $this->number_installments,
                    'soft_descriptor' => $this->soft_descriptor,
                    'dynamic_mcc' => $this->dynamic_mcc,
                    'card' => [
                        'card_id' => $this->card_card_id,
                        'number' => $this->card_number,
                        'expiration_month' => $this->card_expiration_month,
                        'expiration_year' => $this->card_expiration_year,
                        'cardholder_name' => $this->card_cardholder_name,
                        'security_code' => $this->card_security_code,
                        'brand' => $this->card_brand,
                        'number_token' => $this->card_number_token,
                        'entry_mode' => $this->card_entry_mode,
                        'seq_number' => $this->card_seq_number,
                        'pin_block' => $this->card_pin_block,
                        'pin_key_id' => $this->card_pin_key_id,
                        'ksn' => $this->card_ksn,
                        'emv' => $this->card_emv,
                        'aid' => $this->card_aid,
                        'cardholder_verification_method' => $this->card_cardholder_verification_method,
                        'aggregator' => $this->card_aggregator,
                        'service_code' => [
                            'interchange' => $this->card_service_code_interchange,
                            'chip' => $this->card_service_code_chip,
                            'authorization_process' => $this->card_service_code_authorization_process,
                            'pin_required' => $this->card_service_code_pin_required,
                            'range_of_services' => $this->card_service_code_range_of_services,
                        ],
                        'track_1' => $this->card_track_1,
                        'track_2' => $this->card_track_2,
                        'encrypted_pan' => [
                            'ksn' => $this->card_encrypted_pan_ksn,
                            'cryptogram' => $this->card_encrypted_pan_cryptogram,
                        ],
                        'encrypted_track_1' => [
                            'ksn' => $this->card_encrypted_track_1_ksn,
                            'cryptogram' => $this->card_encrypted_track_1_cryptogram,
                        ],
                        'encrypted_track_2' => [
                            'ksn' => $this->card_encrypted_track_2_ksn,
                            'cryptogram' => $this->card_encrypted_track_2_cryptogram,
                        ],
                        'encrypted_service_code' => [
                            'ksn' => $this->card_encrypted_service_code_ksn,
                            'cryptogram' => $this->card_encrypted_service_code_cryptogram,
                        ],
                    ],
                    'tokenization' => [
                        'type' => $this->tokenization_type,
                        'cryptogram' => $this->tokenization_cryptogram,
                        'eci' => $this->tokenization_eci,
                        'requestor_id' => $this->tokenization_requestor_id,
                    ],
                    'wallet' => [
                        'type' => $this->wallet_type,
                        'id' => $this->wallet_id,
                        'merchant_id' => $this->wallet_merchant_id,
                        'authorization_token' => $this->wallet_authorization_token,
                        'tag' => $this->wallet_tag,
                        'fund_transfer' => [
                            'pay_action' => $this->wallet_fund_transfer_pay_action,
                            'receiver' => [
                                'account_number' => $this->wallet_fund_transfer_receiver_account_number,
                                'account_type' => $this->wallet_fund_transfer_receiver_account_type,
                                'first_name' => $this->wallet_fund_transfer_receiver_first_name,
                                'middle_name' => $this->wallet_fund_transfer_receiver_middle_name,
                                'last_name' => $this->wallet_fund_transfer_receiver_last_name,
                                'addr_street' => $this->wallet_fund_transfer_receiver_addr_street,
                                'addr_city' => $this->wallet_fund_transfer_receiver_addr_city,
                                'addr_state' => $this->wallet_fund_transfer_receiver_addr_state,
                                'addr_country' => $this->wallet_fund_transfer_receiver_addr_country,
                                'addr_postal_code' => $this->wallet_fund_transfer_receiver_addr_postal_code,
                                'nationality' => $this->wallet_fund_transfer_receiver_nationality,
                                'phone' => $this->wallet_fund_transfer_receiver_phone,
                                'date_of_birth' => $this->wallet_fund_transfer_receiver_date_of_birth,
                                'id_type' => $this->wallet_fund_transfer_receiver_id_type,
                                'id_num' => $this->wallet_fund_transfer_receiver_id_num,
                            ],
                        ],
                        'capture_type' => $this->wallet_capture_type,
                        'ticket_number' => $this->wallet_ticket_number,
                        'capture_channel' => $this->wallet_capture_channel,
                        'identification' => $this->wallet_identification,
                        'plans' => $this->wallet_plans,
                        'sub_plan' => $this->wallet_sub_plan,
                    ],
                    'xid' => $this->xid,
                    'ucaf' => $this->ucaf,
                    'eci' => $this->eci,
                    'tdsdsxid' => $this->tdsdsxid,
                    'tdsver' => $this->tdsver,
                    'terminal' => [
                        'terminal_number' => $this->terminal_terminal_number,
                        'logical_code' => $this->terminal_logical_code,
                        'serial_number' => $this->terminal_serial_number,
                    ],
                ],
                'sub_merchant' => [
                    'identification_code' => $this->sub_merchant_identification_code,
                    'gateway_id' => $this->sub_merchant_gateway_id,
                    'document_type' => $this->sub_merchant_document_type,
                    'document_number' => $this->sub_merchant_document_number,
                    'address' => $this->sub_merchant_address,
                    'city' => $this->sub_merchant_city,
                    'state' => $this->sub_merchant_state,
                    'postal_code' => $this->sub_merchant_postal_code,
                    'district' => $this->sub_merchant_district,
                    'country_code' => $this->sub_merchant_country_code,
                    'address_number' => $this->sub_merchant_address_number,
                    'address_complement' => $this->sub_merchant_address_complement,
                ],
                'additional_data' => [
                    'split' => [
                        'subseller_list_payment' => $this->split_subseller_list_payment,
                    ],
                    'url' => $this->url,
                    'phone_number' => $this->phone_number,
                    'device' => [
                        'ip_address' => $this->device_ip_address,
                        'device_id' => $this->device_device_id,
                        'finger_print' => $this->device_finger_print,
                    ],
                    'customer' => [
                        'document_type' => $this->customer_document_type,
                        'document_number' => $this->customer_document_number,
                        'email' => $this->customer_email,
                        'name' => $this->customer_name,
                        'phone_number' => $this->customer_phone_number,
                        'billing_address' => [
                            'street' => $this->customer_billing_address_street,
                            'number' => $this->customer_billing_address_number,
                            'district' => $this->customer_billing_address_district,
                            'city' => $this->customer_billing_address_city,
                            'state' => $this->customer_billing_address_state,
                            'country' => $this->customer_billing_address_country,
                            'postal_code' => $this->customer_billing_address_postal_code,
                            'complement' => $this->customer_billing_address_complement,
                            'type' => $this->customer_billing_address_type,
                        ],
                        'shippings' => [
                            'address' => $this->customer_shippings_address,
                            'street' => $this->customer_shippings_street,
                            'number' => $this->customer_shippings_number,
                            'district' => $this->customer_shippings_district,
                            'city' => $this->customer_shippings_city,
                            'country' => $this->customer_shippings_country,
                            'postal_code' => $this->customer_shippings_postal_code,
                            'complement' => $this->customer_shippings_complement,
                            'type' => $this->customer_shippings_type,
                        ],
                    ],
                    'order' => [
                        'items' => $this->order_items,
                    ],
                    'installment' => [
                        'quote_id' => $this->installment_quote_id,
                        'schema' => $this->installment_schema,
                        'type' => $this->installment_type,
                        'code' => $this->installment_code,
                        'number' => $this->installment_number,
                    ],
                    'airline' => [
                        'boarding_fee' => $this->airline_boarding_fee,
                        'passenger_code' => $this->airline_passenger_code,
                        'company_id' => $this->airline_company_id,
                        'airline_code' => $this->airline_airline_code,
                        'travel_agency_code' => $this->airline_travel_agency_code,
                        'ticket_number' => $this->airline_ticket_number,
                    ],
                    'rates' => $this->rates,
                    'dynamic_currency_conversion' => [
                        'currency' => $this->dynamic_currency_conversion_currency,
                        'amount' => $this->dynamic_currency_conversion_amount,
                        'conversion_rate' => $this->dynamic_currency_conversion_conversion_rate,
                        'date' => $this->dynamic_currency_conversion_date,
                        'markup' => $this->dynamic_currency_conversion_markup,
                        'source' => [
                            'id' => $this->dynamic_currency_conversion_source_id,
                            'name' => $this->dynamic_currency_conversion_source_name,
                        ],
                    ],
                    'regional_regulation_code' => $this->regional_regulation_code,
                    'cross_border_data' => [
                        'consumer_data' => [
                            'email' => $this->cross_border_data_consumer_data_email,
                            'first_name' => $this->cross_border_data_consumer_data_first_name,
                            'last_name' => $this->cross_border_data_consumer_data_last_name,
                            'legal_name' => $this->cross_border_data_consumer_data_legal_name,
                            'document_number' => $this->cross_border_data_consumer_data_document_number,
                            'type' => $this->cross_border_data_consumer_data_type,
                        ],
                    ],
                ],
            ],
        ];
    }
}
