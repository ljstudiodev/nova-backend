<?php

namespace Resource;

use App\DTO\Response\Payment\PaymentResponseDTO;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\PaymentResponseResource;
use App\Models\Payment;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentResourcesTest extends TestCase
{
    private const MODEL_KEYS = ['id', 'transaction_id', 'payment_method', 'status', 'value_paid', 'created_at', 'user', 'course'];

    private const GATEWAY_KEYS = [
        'transaction_id', 'payment_method', 'status', 'api_request',
        'pix_qr_code_image', 'pix_copy_paste', 'slip_bar_code', 'slip_pdf_url', 'due_date',
        'card_brand', 'card_last_digits', 'installments', 'gateway_raw_response',
    ];

    private function gatewayDto(): PaymentResponseDTO
    {
        return PaymentResponseDTO::fromArray([
            'transaction_id' => 'txn_abc123',
            'payment_method' => PaymentMethod::CREDIT,
            'status' => PaymentStatus::PENDING,
            'name' => 'Fulano',
            'doc' => '12345678900',
            'value_paid' => 1000,
            'card_brand' => PaymentCardBrand::cases()[0],
            'card_last_digits' => '4242',
            'installments' => '3',
            'gateway_raw_response' => ['id' => 'gw_1'],
        ]);
    }

    #[Test]
    public function payment_resource_returns_only_the_model_fields(): void
    {
        $payment = Payment::factory()->create();
        $payment->load(['user', 'course']);

        $data = (new PaymentResource($payment))->resolve(new Request());

        $this->assertEqualsCanonicalizing(self::MODEL_KEYS, array_keys($data));
        $this->assertSame($payment->transaction_id, $data['transaction_id']);
    }

    #[Test]
    public function payment_resource_does_not_expose_gateway_fields(): void
    {
        $payment = Payment::factory()->create();
        $payment->load(['user', 'course']);

        $data = (new PaymentResource($payment))->resolve(new Request());

        foreach (array_diff(self::GATEWAY_KEYS, self::MODEL_KEYS) as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }

    #[Test]
    public function payment_response_resource_returns_only_the_gateway_fields(): void
    {
        $data = (new PaymentResponseResource($this->gatewayDto()))->resolve(new Request());

        $this->assertEqualsCanonicalizing(self::GATEWAY_KEYS, array_keys($data));
        $this->assertSame('txn_abc123', $data['transaction_id']);
        $this->assertSame('4242', $data['card_last_digits']);
        $this->assertSame('3', $data['installments']);
        $this->assertSame(['id' => 'gw_1'], $data['gateway_raw_response']);
    }

    #[Test]
    public function payment_response_resource_does_not_expose_model_relations(): void
    {
        $data = (new PaymentResponseResource($this->gatewayDto()))->resolve(new Request());

        $this->assertArrayNotHasKey('user', $data);
        $this->assertArrayNotHasKey('course', $data);
    }

    #[Test]
    public function payment_response_resource_keeps_null_gateway_fields_in_the_payload(): void
    {
        $data = (new PaymentResponseResource($this->gatewayDto()))->resolve(new Request());

        $this->assertArrayHasKey('pix_qr_code_image', $data);
        $this->assertNull($data['pix_qr_code_image']);
        $this->assertArrayHasKey('due_date', $data);
        $this->assertNull($data['due_date']);
    }
}
