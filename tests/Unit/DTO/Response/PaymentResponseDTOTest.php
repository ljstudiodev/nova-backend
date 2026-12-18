<?php

namespace Tests\Unit\DTO\Response;

use App\DTO\Response\Payment\PaymentResponseDTO;
use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_required_fields_only()
    {
        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_abc',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
        ]);

        $this->assertEquals('tx_abc', $dto->transaction_id);
        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER, $dto->payment_method);
        $this->assertEquals(PaymentStatus::PENDING, $dto->status);
        $this->assertEquals(PaymentApiRequest::GENERATE_PAYMENT, $dto->api_request);
        $this->assertNull($dto->pix_qr_code_image);
        $this->assertNull($dto->pix_copy_paste);
        $this->assertNull($dto->slip_bar_code);
        $this->assertNull($dto->slip_pdf_url);
        $this->assertNull($dto->due_date);
        $this->assertNull($dto->card_brand);
        $this->assertNull($dto->card_last_digits);
        $this->assertNull($dto->installments);
        $this->assertNull($dto->gateway_raw_response);
    }

    #[Test]
    public function it_creates_dto_with_pix_payload()
    {
        $dueDate = Carbon::create(2026, 12, 31);
        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_pix',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'pix_qr_code_image' => 'data:image/png;base64,iVBOR...',
            'pix_copy_paste' => '00020126580014br.gov.bcb.pix...',
            'due_date' => $dueDate,
        ]);

        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER, $dto->payment_method);
        $this->assertEquals('data:image/png;base64,iVBOR...', $dto->pix_qr_code_image);
        $this->assertEquals('00020126580014br.gov.bcb.pix...', $dto->pix_copy_paste);
        $this->assertEquals($dueDate, $dto->due_date);
    }

    #[Test]
    public function it_creates_dto_with_slip_payload()
    {
        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_slip',
            'payment_method' => PaymentMethod::DEBIT,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'slip_bar_code' => '34191.09008 61207.727285 71444.470001 6 94430000010000',
            'slip_pdf_url' => 'https://api.bank.com/boletos/abc.pdf',
        ]);

        $this->assertEquals(PaymentMethod::DEBIT, $dto->payment_method);
        $this->assertStringContainsString('34191', $dto->slip_bar_code);
        $this->assertStringContainsString('boletos', $dto->slip_pdf_url);
    }

    #[Test]
    public function it_creates_dto_with_card_payload()
    {
        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_card',
            'payment_method' => PaymentMethod::CREDIT,
            'status' => PaymentStatus::APPROVED,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'card_brand' => PaymentCardBrand::VISA,
            'card_last_digits' => '4242',
            'installments' => '3',
        ]);

        $this->assertEquals(PaymentCardBrand::VISA, $dto->card_brand);
        $this->assertEquals('4242', $dto->card_last_digits);
        $this->assertEquals('3', $dto->installments);
    }

    #[Test]
    public function it_converts_dto_to_array_with_snake_case_keys()
    {
        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::CHECK_PAYMENT,
        ]);
        $array = $dto->toArray();

        $this->assertArrayHasKey('transaction_id', $array);
        $this->assertArrayHasKey('payment_method', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('api_request', $array);
        $this->assertArrayHasKey('pix_qr_code_image', $array);
        $this->assertArrayHasKey('slip_bar_code', $array);
        $this->assertArrayHasKey('card_last_digits', $array);
        $this->assertArrayHasKey('gateway_raw_response', $array);
    }

    #[Test]
    public function it_preserves_gateway_raw_response_as_array()
    {
        $rawResponse = ['id' => 'ch_123', 'status' => 'succeeded', 'amount' => 1000];

        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'gateway_raw_response' => $rawResponse,
        ]);

        $this->assertIsArray($dto->gateway_raw_response);
        $this->assertEquals('ch_123', $dto->gateway_raw_response['id']);
    }

    #[Test]
    public function it_defaults_id_to_null_when_omitted()
    {
        $dto = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_abc',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
        ]);

        $this->assertNull($dto->id);
        $this->assertArrayHasKey('id', $dto->toArray());
        $this->assertNull($dto->toArray()['id']);
    }

    #[Test]
    public function it_creates_dto_with_id()
    {
        $dto = PaymentResponseDTO::fromArray([
            'id' => 42,
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_abc',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
        ]);

        $this->assertSame(42, $dto->id);
        $this->assertSame(42, $dto->toArray()['id']);
    }

    #[Test]
    public function it_survives_a_round_trip_through_to_array_and_from_array_with_a_new_id()
    {
        $original = PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_abc',
            'payment_method' => PaymentMethod::INSTANT_TRANSFER,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'pix_copy_paste' => 'copy-paste',
        ]);

        $copy = PaymentResponseDTO::fromArray(array_merge($original->toArray(), ['id' => 9]));

        $this->assertSame(9, $copy->id);
        $this->assertSame($original->transaction_id, $copy->transaction_id);
        $this->assertSame($original->pix_copy_paste, $copy->pix_copy_paste);
        $this->assertSame($original->status, $copy->status);
    }
}
