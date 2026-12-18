<?php

namespace App\Validators\Payment;

use App\DTO\Response\Payment\PaymentAdjustmentResponseDTO;
use App\DTO\Response\Payment\PaymentCancelResponseDTO;
use App\DTO\Response\Payment\PaymentCaptureResponseDTO;
use App\DTO\Response\Payment\PaymentCardTokenResponseDTO;
use App\DTO\Response\Payment\PaymentContinue3DSResponseDTO;
use App\DTO\Response\Payment\PaymentCreateAuthorizeResponseDTO;
use App\DTO\Response\Payment\PaymentInit3DSResponseDTO;
use App\DTO\Response\Payment\PaymentInvoiceResponseDTO;
use App\DTO\Response\Payment\PaymentPixResponseDTO;
use App\DTO\Response\Payment\PaymentValidate3DSResponseDTO;
use App\Enums\Payment\Payment3DSStatus;
use App\Enums\Payment\PaymentStatus;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentApiResponseValidator
{
    public function validateCardTokenResponse(PaymentCardTokenResponseDTO $dto): void{
        Validator::make($dto->toArray(), ['number_token' => ['required', 'string', 'max:128']])->validate();
    }

    public function validateAuthorizeResponse(PaymentCreateAuthorizeResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->createAuthorizeRules())->validate();
    }

    public function validateCancelResponse(PaymentCancelResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->cancelRules())->validate();
    }

    public function validateAdjustmentResponse(PaymentAdjustmentResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->adjustmentRules())->validate();
    }

    public function validateCaptureResponse(PaymentCaptureResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->captureRules())->validate();
    }

    public function validateInvoiceResponse(PaymentInvoiceResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->invoiceRules())->validate();
    }

    public function validatePixResponse(PaymentPixResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->pixRules())->validate();
    }

    public function validateInit3DSResponse(PaymentInit3DSResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->init3DSRules($dto->status))->validate();
    }

    public function validateContinue3DSResponse(PaymentContinue3DSResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->continue3DSRules($dto->status))->validate();
    }

    public function validateValidate3DSResponse(PaymentValidate3DSResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->validate3DSRules())->validate();
    }

    /**
     * A documentação não marca campos obrigatórios na resposta. Só o status é exigido, porque sem ele
     * não há como saber o resultado; um campo a mais exigido aqui poderia rejeitar uma cobrança já feita.
     */
    private function createAuthorizeRules(): array{
        $rules = [
            'status' => ['required', 'string', Rule::enum(PaymentStatus::class)],
            'cashout' => ['array'],
            'cashout.cashout_amount' => ['nullable', 'integer'],
            'boleto' => ['array'],
            'boleto.pix' => ['array'],
            'boleto._links' => ['nullable', 'array', 'list'],
            'boleto._links.*' => ['array'],
            'additional_data' => ['nullable', 'array'],
        ];

        $strings = [
            'idempotency_key', 'seller_id', 'request_id', 'payment_id', 'order_id', 'amount', 'currency',
            'payment_method', 'received_at', 'transaction_id', 'transaction_link_identifier',
            'original_transaction_id', 'authorized_at', 'reason_code', 'reason_message', 'acquirer',
            'soft_descriptor', 'brand', 'authorization_code', 'acquirer_transaction_id', 'eci',
            'payment_received_timestamp', 'card_id', 'merchant_advice_code',
            'boleto.boleto_id', 'boleto.bank', 'boleto.status_code', 'boleto.status_label',
            'boleto.typeful_line', 'boleto.bar_code', 'boleto.issue_date', 'boleto.expiration_date',
            'boleto.our_number', 'boleto.document_number',
            'boleto.pix.cod_qrcode', 'boleto.pix.cod_url_qrcode',
            'boleto._links.*.href', 'boleto._links.*.rel', 'boleto._links.*.type',
        ];

        foreach ($strings as $field) {
            $rules[$field] = ['nullable', 'string'];
        }

        return $rules;
    }

    /** Mesma postura do create: só o status é exigido, e precisa ser um dos documentados para o cancelamento. */
    private function cancelRules(): array{
        $rules = [
            'status' => ['required', 'string', Rule::in(PaymentStatus::statusCancel())],
            'amount' => ['nullable', 'integer'],
            'cashout_amount' => ['nullable', 'integer'],
        ];

        $strings = [
            'idempotency_key', 'seller_id', 'request_id', 'payment_id', 'order_id', 'currency',
            'reason_code', 'reason_message', 'canceled_at', 'custom_key',
        ];

        foreach ($strings as $field) {
            $rules[$field] = ['nullable', 'string'];
        }

        return $rules;
    }

    /** O ajuste responde com o mesmo model do create, então as rules são as mesmas. */
    private function adjustmentRules(): array{
        return $this->createAuthorizeRules();
    }

    private function captureRules(): array{
        $rules = [
            'status' => ['required', 'string', Rule::in(PaymentStatus::statusCapture())],
            'amount' => ['nullable', 'integer'],
        ];

        $strings = [
            'idempotency_key', 'seller_id', 'payment_id', 'order_id', 'currency',
            'reason_code', 'reason_message', 'captured_at',
        ];

        foreach ($strings as $field) {
            $rules[$field] = ['nullable', 'string'];
        }

        return $rules;
    }

    /** Além do status, o payment_id é exigido: sem ele não há como consultar o boleto depois. */
    private function invoiceRules(): array{
        $rules = [
            'status' => ['required', 'string', Rule::in(PaymentStatus::statusBoleto())],
            'payment_id' => ['required', 'string', 'max:36'],
            'amount' => ['nullable', 'integer'],
            'boleto' => ['array'],
            // a data vira o vencimento devolvido ao front
            'boleto.expiration_date' => ['nullable', 'date_format:d/m/Y'],
            '_links' => ['nullable', 'array', 'list'],
            '_links.*.href' => ['nullable', 'string'],
            '_links.*.rel' => ['nullable', 'string'],
            '_links.*.type' => ['nullable', 'string'],
        ];

        $strings = [
            'seller_id', 'payment_guid', 'created', 'modified',
            'currency', 'order_id', 'received_at', '_id',
            'boleto.boleto_id', 'boleto.boleto_guid', 'boleto.status_code', 'boleto.status_label',
            'boleto.our_number', 'boleto.document_number', 'boleto.expiration_date', 'boleto.issue_date',
            'boleto.typeful_line', 'boleto.bank', 'boleto.payment_place', 'boleto.currency_type',
            'boleto.accept', 'boleto.document_date', 'boleto.bar_code', 'boleto.mensagem',
        ];

        foreach ($strings as $field) {
            $rules[$field] ??= ['nullable', 'string'];
        }

        return $rules;
    }

    /** Exige o status e o payment_id; o código "copia e cola" é obrigatório enquanto o PIX aguarda pagamento. */
    private function pixRules(): array{
        $rules = [
            'status' => ['required', 'string', Rule::in(PaymentStatus::statusPix())],
            'payment_id' => ['required', 'string', 'max:36'],
            'additional_data' => ['array'],
            'additional_data.qr_code' => ['required_if:status,' . PaymentStatus::PENDING->value, 'nullable', 'string'],
            'additional_data.aids' => ['nullable', 'array'],
            'additional_data.extra_time_qrcode' => ['nullable', 'integer'],
            'additional_data.expiration_date_qrcode' => ['nullable', 'date'],
            'is_split' => ['nullable', 'boolean'],
        ];

        $strings = [
            'description', 'idempotency_key', 'additional_data.transaction_id', 'additional_data.qr_code_nfc',
            'additional_data.creation_date_qrcode', 'additional_data.psp_code',
        ];

        foreach ($strings as $field) {
            $rules[$field] = ['nullable', 'string'];
        }

        return $rules;
    }

    /** O status define o próximo passo; o transaction_id é exigido enquanto a autenticação não terminou. */
    private function init3DSRules(?string $status): array{
        $finished = [Payment3DSStatus::AUTHENTICATED->value, Payment3DSStatus::DENIED->value];

        $rules = [
            'status' => ['required', 'string', Rule::enum(Payment3DSStatus::class)],
            'transaction_id' => [Rule::requiredIf(!in_array($status, $finished, true)), 'nullable', 'string'],
            'tx_id' => ['nullable', 'integer'],
            'xid' => ['nullable', 'string', 'max:40'],
        ];

        foreach (['md', 'protocol', 'operation', 'tds_method_content', 'redirect_html_template'] as $field) {
            $rules[$field] = ['nullable', 'string'];
        }

        return $rules;
    }

    /** Quando há desafio, exige o formulário do banco ou o HTML de redirecionamento. */
    private function continue3DSRules(?string $status): array{
        $form = $status === Payment3DSStatus::PENDING_CHALLENGE->value ? ['required_without:redirect_html_template'] : [];

        return array_merge($this->authentication3DSRules(), [
            'redirect_html_template' => ['nullable', 'string'],
            'acs_redirect_form' => [...$form, 'nullable', 'array'],
            'acs_redirect_form.action_url' => ['required_with:acs_redirect_form', 'string'],
            'acs_redirect_form.method' => ['nullable', 'string'],
            'acs_redirect_form.creq' => ['nullable', 'string'],
            'acs_redirect_form.threeDSSessionData' => ['nullable', 'string'],
        ]);
    }

    private function validate3DSRules(): array{
        return $this->authentication3DSRules();
    }

    /** Campos comuns a continue e validations. */
    private function authentication3DSRules(): array{
        $rules = [
            'status' => ['required', 'string', Rule::enum(Payment3DSStatus::class)],
            'tx_id' => ['nullable', 'integer'],
            'xid' => ['nullable', 'string', 'max:40'],
            'eci' => ['nullable', 'string', 'size:2'],
        ];

        foreach (['transaction_id', 'md', 'protocol', 'operation', 'cavv', 'ds_trans_id'] as $field) {
            $rules[$field] = ['nullable', 'string'];
        }

        return $rules;
    }
}
