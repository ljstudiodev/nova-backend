<?php

namespace App\Validators\Payment;

use App\DTO\Service\Payment\PaymentContinue3DSServiceDTO;
use App\DTO\Service\Payment\PaymentInit3DSServiceDTO;
use App\DTO\Service\Payment\PaymentAdjustmentServiceDTO;
use App\DTO\Service\Payment\PaymentCancelServiceDTO;
use App\DTO\Service\Payment\PaymentCaptureServiceDTO;
use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use App\DTO\Service\Payment\PaymentInvoiceServiceDTO;
use App\DTO\Service\Payment\PaymentPixServiceDTO;
use App\DTO\Service\Payment\PaymentValidate3DSServiceDTO;
use App\Enums\Payment\PaymentBillingAddressType;
use App\Enums\Payment\PaymentCardAggregator;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentCardEntryMode;
use App\Enums\Payment\PaymentCardholderVerificationMethod;
use App\Enums\Payment\PaymentConsumerType;
use App\Enums\Payment\PaymentCredentialsOnFileType;
use App\Enums\Payment\PaymentCurrency;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentServiceCodeAuthorizationProcess;
use App\Enums\Payment\PaymentServiceCodeInterchange;
use App\Enums\Payment\PaymentServiceCodePinRequired;
use App\Enums\Payment\PaymentServiceCodeRangeOfServices;
use App\Enums\Payment\PaymentSubMerchantDocumentType;
use App\Enums\Payment\PaymentTokenizationType;
use App\Enums\Payment\PaymentTransactionMethod;
use App\Enums\Payment\PaymentTransactionType;
use App\Enums\Payment\PaymentWalletAccountType;
use App\Enums\Payment\PaymentWalletCaptureType;
use App\Enums\Payment\PaymentWalletId;
use App\Enums\Payment\PaymentWalletPayAction;
use App\Enums\Payment\PaymentWalletPlan;
use App\Enums\Payment\PaymentWalletReceiverIdType;
use App\Enums\Payment\PaymentWalletSubPlan;
use App\Enums\Payment\PaymentWalletTag;
use App\Enums\Payment\PaymentWalletType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentApiRequestValidator
{
    public function validateCardTokenRequest(\App\DTO\Service\Payment\PaymentCardTokenServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, [
            'card_number' => ['required', 'string', 'digits_between:13,19'],
            'customer_id' => ['sometimes', 'string', 'max:100'],
        ])->validate();
        return $body;
    }

    /**
     * Valida o toArray() do DTO e devolve o body pronto para envio, sem nulos e sem objetos vazios.
     */
    public function validateAuthorizeRequest(PaymentCreateAuthorizeServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->createAuthorizeRules())->validate();

        return $body;
    }

    public function validateCancelRequest(PaymentCancelServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->cancelRules())->validate();
        return $body;
    }

    public function validateAdjustmentRequest(PaymentAdjustmentServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->adjustmentRules())->validate();
        return $body;
    }

    public function validateCaptureRequest(PaymentCaptureServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->captureRules())->validate();
        return $body;
    }

    public function validateInvoiceRequest(PaymentInvoiceServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->invoiceRules())->validate();
        return $body;
    }

    public function validatePixRequest(PaymentPixServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->pixRules())->validate();
        return $body;
    }

    public function validateInit3DSRequest(PaymentInit3DSServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->init3DSRules())->validate();
        return $body;
    }

    public function validateContinue3DSRequest(PaymentContinue3DSServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->continue3DSRules())->validate();
        return $body;
    }

    public function validateValidate3DSRequest(PaymentValidate3DSServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->validate3DSRules())->validated();
        return $body;
    }

    /** Mantém false, 0 e string vazia. */
    private function withoutEmpty(array $data): array{
        $isList = array_is_list($data);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $value = $this->withoutEmpty($value);
            }

            if ($value === null || $value === []) {
                unset($data[$key]);
            }
        }

        return $isList ? array_values($data) : $data;
    }

    private function createAuthorizeRules(): array{
        return array_merge(
            [
                'idempotency_key' => ['required', 'string'],
                'request_id' => ['sometimes', 'string'],
                'order_id' => ['required', 'string'],
                'data' => ['required', 'array'],
                'data.amount' => ['required', 'integer'],
                'data.currency' => ['sometimes', 'string', Rule::enum(PaymentCurrency::class)],
                'data.customer_id' => ['sometimes', 'string'],
                'data.cashout' => ['sometimes', 'array'],
                'data.cashout.cashout_amount' => ['required_with:data.cashout', 'integer'],
            ],
            $this->paymentRules(),
            $this->cardRules(),
            $this->walletRules(),
            $this->subMerchantRules(),
            $this->additionalDataRules(),
        );
    }

    private function cancelRules(): array{
        return [
            'idempotency_key' => ['required', 'string'],
            'payment_id' => ['required', 'string', 'exists:payments,transaction_id'],
            'payment_method' => ['sometimes', Rule::in(['CREDIT', 'DEBIT', 'CREDIT_AUTHORIZATION', 'CREDIT_PRE_AUTHORIZATION', 'PIX'])],
            'amount' => ['sometimes', 'integer', 'min:1']
        ];
    }

    private function adjustmentRules(): array{
        return [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'request_id' => ['sometimes', 'string', 'uuid'],
            'data' => ['required', 'array'],
            'data.amount' => ['required', 'integer', 'min:1'],
            'data.payment' => ['required', 'array'],
            'data.payment.payment_id' => ['required', 'string', 'max:36', 'exists:payments,transaction_id'],
            // o ajuste só existe para pré-autorização
            'data.payment.payment_method' => ['required', 'string', Rule::in([PaymentTransactionMethod::CREDIT_PRE_AUTHORIZATION->value])],
        ];
    }

    private function captureRules(): array{
        return [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'payment_id' => ['required', 'string', 'max:36', 'exists:payments,transaction_id'],
            'amount' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    private function invoiceRules(): array{
        $customer = 'data.customer';
        $address = "$customer.billing_address";
        $boleto = 'data.boleto';

        $rules = [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'request_id' => ['required', 'string', 'uuid'],
            'data' => ['required', 'array'],
            'data.amount' => ['required', 'integer', 'min:1'],
            'data.currency' => ['sometimes', 'string', Rule::enum(PaymentCurrency::class)],
            'data.payment' => ['required', 'array'],
            'data.payment.payment_id' => ['sometimes', 'string', 'max:36'],
            'data.payment.payment_method' => ['required', 'string', Rule::in([PaymentMethod::BOLETO->value])],

            'data.order' => ['required', 'array'],
            'data.order.order_id' => ['required', 'string', 'max:36'],
            'data.order.sales_tax' => ['sometimes', 'numeric'],
            'data.order.product_type' => ['sometimes', Rule::in([
                'cash_carry', 'digital_content', 'digital_goods', 'digital_physical', 'gift_card',
                'physical_goods', 'renew_subs', 'shareware', 'service',
            ])],

            // nome e documento: a documentação os marca como obrigatórios para boleto
            $customer => ['required', 'array'],
            "$customer.first_name" => ['sometimes', 'string', 'max:40'],
            "$customer.last_name" => ['sometimes', 'string', 'max:80'],
            "$customer.name" => ['required', 'string', 'max:40'],
            "$customer.document_type" => ['required', 'string', Rule::in(['CPF', 'CNPJ'])],
            "$customer.document_number" => ['required', 'string', 'min:11', 'max:15'],
            "$customer.email" => ['sometimes', 'string', 'email'],
            "$customer.phone_number" => ['sometimes', 'string', 'max:15'],
            $address => ['sometimes', 'array'],

            $boleto => ['sometimes', 'array'],
            "$boleto.our_number" => ['sometimes', 'string', 'max:12'],
            "$boleto.document_number" => ['sometimes', 'string', 'min:11', 'max:15'],
            "$boleto.expiration_date" => ['sometimes', 'string', 'date_format:d/m/Y'],
            "$boleto.instructions" => ['sometimes', 'string', 'max:1000'],
            "$boleto.provider" => ['sometimes', 'string', Rule::in(['santander'])],
            "$boleto.guarantor_name" => ['sometimes', 'string'],
            "$boleto.guarantor_document_type" => ['sometimes', 'string'],
            "$boleto.guarantor_document_number" => ['sometimes', 'string'],
        ];

        foreach (['street', 'number', 'complement', 'district', 'city', 'state', 'country', 'postal_code'] as $field) {
            $rules["$address.$field"] = ['sometimes', 'string'];
        }

        return $rules;
    }

    private function pixRules(): array{
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', Rule::enum(PaymentCurrency::class)],
            'customer_id' => ['required', 'string', 'max:36'],
            'order_id' => ['sometimes', 'string', 'max:100'],
            'idempotency_key' => ['sometimes', 'string', 'max:64'],
            'data' => ['sometimes', 'array'],
            'data.additional_data' => ['sometimes', 'array'],
        ];
    }

    private function init3DSRules(): array{
        $card = 'payment_method';

        $rules = [
            'currency' => ['required', 'string', Rule::enum(PaymentCurrency::class)],
            'amount' => ['required', 'integer', 'min:1'],
            // a especificação não marca md e term_url como obrigatórios, mas sem eles não há como casar o retorno
            'md' => ['required', 'string'],
            'term_url' => ['required', 'string'],
            'description' => ['sometimes', 'string'],
            'operation' => ['sometimes', 'string', Rule::in(['CREDIT', 'DEBIT'])],

            $card => ['required', 'array'],
            "$card.number_token" => ['required', 'string'],
            "$card.security_code" => ['required', 'string', 'min:3', 'max:4'],
            "$card.expiration_month" => ['required', 'string', 'size:2'],
            "$card.expiration_year" => ['required', 'string', 'size:2'],

            'extra_fields' => ['sometimes', 'array'],
            'extra_fields.data_only' => ['sometimes', 'array'],
            'extra_fields.data_only.requestor_challenge_indicator' => ['sometimes', 'string', 'size:2'],
        ];

        $maxLengths = [
            'street' => 60, 'number' => 10, 'complement' => 60, 'district' => 40, 'city' => 40,
            'state' => 20, 'country' => 2, 'postal_code' => 8, 'reference' => 80,
        ];

        foreach (['extra_fields.billing_address', 'extra_fields.shipping_address'] as $address) {
            $rules[$address] = ['sometimes', 'array'];

            foreach ($maxLengths as $field => $max) {
                $required = in_array($field, ['street', 'number', 'country', 'postal_code'], true);
                $rules["$address.$field"] = [$required ? "required_with:$address" : 'sometimes', 'string', "max:$max"];
            }
        }

        return $rules;
    }

    private function continue3DSRules(): array{
        return [
            // a especificação não marca obrigatórios; sem o transaction_id não há o que continuar
            'transaction_id' => ['required', 'string'],
            'xid' => ['sometimes', 'string', 'max:40'],
        ];
    }

    private function validate3DSRules(): array{
        return [
            'token' => ['required', 'string'],
        ];
    }

    private function paymentRules(): array{
        return [
            'data.payment' => ['required', 'array'],
            'data.payment.payment_id' => ['sometimes', 'string', 'max:36'],
            'data.payment.payment_method' => ['required', 'string', Rule::enum(PaymentTransactionMethod::class)],
            'data.payment.save_card_data' => ['sometimes', 'boolean'],
            'data.payment.transaction_type' => ['required', 'string', Rule::enum(PaymentTransactionType::class)],
            'data.payment.credentials_on_file_type' => ['sometimes', 'string', Rule::enum(PaymentCredentialsOnFileType::class)],
            'data.payment.transaction_id' => [
                'required_if:data.payment.credentials_on_file_type,'
                    . PaymentCredentialsOnFileType::ONE_CLICK_PAYMENT->value . ','
                    . PaymentCredentialsOnFileType::RECURRING_PAYMENT->value,
                'string',
            ],
            'data.payment.transaction_link_identifier' => ['sometimes', 'string', 'max:36'],
            'data.payment.number_installments' => ['required', 'integer'],
            // sem max: a Getnet trunca acima de 22 caracteres em vez de rejeitar
            'data.payment.soft_descriptor' => ['sometimes', 'string'],
            'data.payment.dynamic_mcc' => ['sometimes', 'string', 'regex:/^[0-9]{1,4}$/'],
            'data.payment.xid' => ['sometimes', 'string', 'max:40'],
            'data.payment.ucaf' => ['sometimes', 'string', 'max:40'],
            'data.payment.eci' => ['sometimes', 'string', 'max:2'],
            'data.payment.tdsdsxid' => ['sometimes', 'string'],
            'data.payment.tdsver' => ['sometimes', 'string'],

            'data.payment.tokenization' => ['sometimes', 'array'],
            'data.payment.tokenization.type' => ['sometimes', 'string', Rule::enum(PaymentTokenizationType::class)],
            'data.payment.tokenization.cryptogram' => ['sometimes', 'string'],
            'data.payment.tokenization.eci' => ['sometimes', 'string'],
            'data.payment.tokenization.requestor_id' => ['sometimes', 'string'],

            'data.payment.terminal' => ['sometimes', 'array'],
            'data.payment.terminal.terminal_number' => ['sometimes', 'string'],
            'data.payment.terminal.logical_code' => ['sometimes', 'string'],
            'data.payment.terminal.serial_number' => ['sometimes', 'string'],
        ];
    }

    private function cardRules(): array{
        $card = 'data.payment.card';

        $rules = [
            $card => ['required', 'array'],
            "$card.card_id" => ['sometimes', 'string', 'max:36'],
            "$card.number" => ['sometimes', 'string', 'max:36'],
            "$card.expiration_month" => ['sometimes', 'string', 'size:2'],
            "$card.expiration_year" => ['sometimes', 'string', 'max:2'],
            "$card.cardholder_name" => ['sometimes', 'string', 'max:26'],
            "$card.security_code" => ['sometimes', 'string', 'min:3', 'max:4'],
            "$card.brand" => ['sometimes', 'string', Rule::enum(PaymentCardBrand::class)],
            "$card.number_token" => ['sometimes', 'string', 'size:128'],
            "$card.entry_mode" => ['sometimes', 'string', Rule::enum(PaymentCardEntryMode::class)],
            "$card.seq_number" => ['sometimes', 'string'],
            "$card.pin_block" => ['sometimes', 'string'],
            "$card.pin_key_id" => ['sometimes', 'string'],
            "$card.ksn" => ['sometimes', 'string'],
            "$card.emv" => ['sometimes', 'string'],
            "$card.aid" => ['sometimes', 'string', 'max:255'],
            "$card.cardholder_verification_method" => ['sometimes', 'string', Rule::enum(PaymentCardholderVerificationMethod::class)],
            "$card.aggregator" => ['sometimes', 'string', Rule::enum(PaymentCardAggregator::class)],
            "$card.track_1" => ['sometimes', 'string'],
            "$card.track_2" => ['sometimes', 'string'],

            "$card.service_code" => ['sometimes', 'array'],
            "$card.service_code.interchange" => ['sometimes', 'string', Rule::enum(PaymentServiceCodeInterchange::class)],
            "$card.service_code.chip" => ['sometimes', 'boolean'],
            "$card.service_code.authorization_process" => ['sometimes', 'string', Rule::enum(PaymentServiceCodeAuthorizationProcess::class)],
            "$card.service_code.pin_required" => ['sometimes', 'string', Rule::enum(PaymentServiceCodePinRequired::class)],
            "$card.service_code.range_of_services" => ['sometimes', 'string', Rule::enum(PaymentServiceCodeRangeOfServices::class)],
        ];

        foreach (['encrypted_pan', 'encrypted_track_1', 'encrypted_track_2', 'encrypted_service_code'] as $object) {
            $rules["$card.$object"] = ['sometimes', 'array'];
            $rules["$card.$object.ksn"] = ["required_with:$card.$object", 'string', 'max:20'];
            $rules["$card.$object.cryptogram"] = ["required_with:$card.$object", 'string'];
        }

        return $rules;
    }

    private function walletRules(): array{
        $wallet = 'data.payment.wallet';
        $transfer = "$wallet.fund_transfer";
        $receiver = "$transfer.receiver";

        $rules = [
            $wallet => ['sometimes', 'array'],
            "$wallet.type" => ['sometimes', 'string', Rule::enum(PaymentWalletType::class)],
            "$wallet.id" => ['sometimes', 'string', Rule::enum(PaymentWalletId::class)],
            "$wallet.merchant_id" => ['sometimes', 'string', 'max:12'],
            "$wallet.authorization_token" => ['sometimes', 'string'],
            "$wallet.tag" => ['sometimes', 'string', Rule::enum(PaymentWalletTag::class)],
            "$wallet.capture_type" => ['sometimes', 'string', Rule::enum(PaymentWalletCaptureType::class)],
            "$wallet.ticket_number" => ['sometimes', 'string'],
            "$wallet.capture_channel" => ['sometimes', 'string'],
            "$wallet.identification" => ['sometimes', 'string'],
            "$wallet.plans" => ['sometimes', 'string', Rule::enum(PaymentWalletPlan::class)],
            "$wallet.sub_plan" => ['sometimes', 'string', Rule::enum(PaymentWalletSubPlan::class)],

            $transfer => ['sometimes', 'array'],
            "$transfer.pay_action" => ['sometimes', 'string', Rule::enum(PaymentWalletPayAction::class)],

            $receiver => ['sometimes', 'array'],
            "$receiver.account_type" => ['sometimes', 'string', Rule::enum(PaymentWalletAccountType::class)],
            "$receiver.middle_name" => ['sometimes', 'string', 'size:1'],
            "$receiver.id_type" => ['sometimes', 'string', Rule::enum(PaymentWalletReceiverIdType::class)],
        ];

        $maxLengths = [
            'account_number' => 20,
            'first_name' => 35,
            'last_name' => 35,
            'addr_street' => 50,
            'addr_city' => 25,
            'addr_state' => 3,
            'addr_country' => 3,
            'addr_postal_code' => 10,
            'nationality' => 3,
            'phone' => 20,
            'date_of_birth' => 8,
            'id_num' => 25,
        ];

        foreach ($maxLengths as $field => $max) {
            $rules["$receiver.$field"] = ['sometimes', 'string', "max:$max"];
        }

        return $rules;
    }

    private function subMerchantRules(): array{
        $merchant = 'data.sub_merchant';
        $required = "required_with:$merchant";

        return [
            $merchant => ['sometimes', 'array'],
            "$merchant.identification_code" => [$required, 'string', 'max:15'],
            "$merchant.gateway_id" => ['sometimes', 'string', 'max:11'],
            "$merchant.document_type" => [$required, 'string', Rule::enum(PaymentSubMerchantDocumentType::class)],
            "$merchant.document_number" => [$required, 'string', 'min:5', 'max:25'],
            "$merchant.address" => [$required, 'string', 'max:60'],
            "$merchant.city" => [$required, 'string', 'max:40'],
            "$merchant.state" => [$required, 'string', 'max:3'],
            "$merchant.postal_code" => ['sometimes', 'string', 'max:15'],
            "$merchant.district" => ['sometimes', 'string', 'max:60'],
            "$merchant.country_code" => ['sometimes', 'string', 'max:3'],
            "$merchant.address_number" => ['sometimes', 'string', 'max:6'],
            "$merchant.address_complement" => ['sometimes', 'string', 'max:60'],
        ];
    }

    private function additionalDataRules(): array{
        $additional = 'data.additional_data';
        $split = "$additional.split";
        $subseller = "$split.subseller_list_payment.*";
        $item = "$subseller.items.*";
        $device = "$additional.device";
        $customer = "$additional.customer";
        $installment = "$additional.installment";
        $airline = "$additional.airline";
        $conversion = "$additional.dynamic_currency_conversion";
        $crossBorder = "$additional.cross_border_data";
        $consumer = "$crossBorder.consumer_data";

        $rules = [
            $additional => ['sometimes', 'array'],
            "$additional.url" => ['sometimes', 'string', 'url'],
            "$additional.phone_number" => ['sometimes', 'string'],

            $split => ['sometimes', 'array'],
            "$split.subseller_list_payment" => ["required_with:$split", 'array', 'list'],
            $subseller => ['array'],
            "$subseller.subseller_id" => ['sometimes', 'string', 'max:25'],
            "$subseller.document_type" => ['sometimes', 'string', 'min:3', 'max:4'],
            "$subseller.document_number" => ['sometimes', 'string', 'min:11', 'max:15'],
            "$subseller.subseller_sale_amount" => ['sometimes', 'integer'],
            "$subseller.items" => ['sometimes', 'array', 'list'],
            $item => ['array'],
            "$item.id" => ['required', 'string', 'max:25'],
            "$item.description" => ['required', 'string'],
            "$item.currency" => ['sometimes', 'string'],
            "$item.amount" => ['required', 'integer'],
            "$item.transaction_rate_percent" => ['sometimes', 'numeric'],
            "$item.transaction_rate_amount" => ['sometimes', 'integer'],
            "$item.payment_plan" => ['sometimes', 'integer'],

            $device => ['sometimes', 'array'],
            "$device.ip_address" => ["required_with:$device", 'string'],
            "$device.device_id" => ["required_with:$device", 'string'],
            "$device.finger_print" => ["required_with:$device", 'string'],

            // obrigatório sempre que additional_data for enviado
            $customer => ["required_with:$additional", 'array'],
            "$customer.billing_address" => ['sometimes', 'array'],
            "$customer.billing_address.type" => ['sometimes', 'string', Rule::enum(PaymentBillingAddressType::class)],
            "$customer.shippings" => ['sometimes', 'array'],

            "$additional.order" => ['sometimes', 'array'],
            "$additional.order.items" => ['sometimes', 'array', 'list'],
            "$additional.order.items.*" => ['array'],

            $installment => ['sometimes', 'array'],
            "$installment.quote_id" => ['sometimes', 'string'],
            "$installment.schema" => ["required_with:$installment", 'string'],
            "$installment.type" => ['sometimes', 'string'],
            "$installment.code" => ['sometimes', 'string'],
            "$installment.number" => ['sometimes', 'numeric'],

            $airline => ['sometimes', 'array'],
            "$airline.boarding_fee" => ['sometimes', 'string'],
            "$airline.passenger_code" => ['sometimes', 'string', 'max:255'],
            "$airline.company_id" => ['sometimes', 'string', 'max:255'],
            "$airline.airline_code" => ['sometimes', 'string', 'size:3'],
            "$airline.travel_agency_code" => ['sometimes', 'string', 'max:8'],
            "$airline.ticket_number" => ['sometimes', 'array', 'list'],

            "$additional.rates" => ['sometimes', 'array', 'list'],
            "$additional.rates.*" => ['array'],
            "$additional.rates.*.key" => ['required', 'string'],
            "$additional.rates.*.value" => ['required', 'numeric'],

            $conversion => ['sometimes', 'array'],
            "$conversion.currency" => ['sometimes', 'string'],
            "$conversion.amount" => ['sometimes', 'numeric'],
            "$conversion.conversion_rate" => ['sometimes', 'numeric'],
            "$conversion.date" => ['sometimes', 'string'],
            "$conversion.markup" => ['sometimes', 'numeric'],
            "$conversion.source" => ['sometimes', 'array'],
            "$conversion.source.id" => ['sometimes', 'string'],
            "$conversion.source.name" => ['sometimes', 'string'],

            "$additional.regional_regulation_code" => ['sometimes', 'array', 'list', 'max:1'],
            "$additional.regional_regulation_code.*" => ['array'],
            "$additional.regional_regulation_code.*.code" => ['required'],
            "$additional.regional_regulation_code.*.invoice" => ['sometimes', 'string', 'max:9'],

            $crossBorder => ['sometimes', 'array'],
            $consumer => ["required_with:$crossBorder", 'array'],
            "$consumer.type" => ["required_with:$consumer", 'string', Rule::enum(PaymentConsumerType::class)],
        ];

        foreach (['document_type', 'document_number', 'email', 'name', 'phone_number'] as $field) {
            $rules["$customer.$field"] = ['sometimes', 'string'];
        }

        foreach (['street', 'number', 'district', 'city', 'state', 'country', 'postal_code', 'complement'] as $field) {
            $rules["$customer.billing_address.$field"] = ['sometimes', 'string'];
        }

        foreach (['address', 'street', 'number', 'district', 'city', 'country', 'postal_code', 'complement', 'type'] as $field) {
            $rules["$customer.shippings.$field"] = ['sometimes', 'string'];
        }

        foreach (['name', 'quantity', 'sku', 'price'] as $field) {
            $rules["$additional.order.items.*.$field"] = ['sometimes', 'string'];
        }

        foreach (['email', 'first_name', 'last_name', 'legal_name', 'document_number'] as $field) {
            $rules["$consumer.$field"] = ["required_with:$consumer", 'string'];
        }

        return $rules;
    }
}
