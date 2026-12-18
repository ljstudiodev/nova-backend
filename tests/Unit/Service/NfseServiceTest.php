<?php

namespace Tests\Unit\Service;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Models\Nfse;
use App\Models\Payment;
use App\Repositories\Implementation\NfseRepository;
use App\Services\Implementation\Nfse\NfseService;
use App\Validators\Nfe\NfseValidator;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseServiceTest extends TestCase
{
    private function service(): NfseService
    {
        return new NfseService(new NfseRepository(new Nfse()), new NfseValidator());
    }

    #[Test]
    public function list_returns_nfes_matching_the_filters()
    {
        $payment = Payment::factory()->create();
        $matching = Nfse::factory()->create(['payment_id' => $payment->id]);
        Nfse::factory()->create();

        $results = $this->service()->list(NfseServiceDTO::fromArray([
            'payment_id' => $payment->id,
            'perPage' => 'all',
        ]));

        $this->assertCount(1, $results);
        $this->assertSame($matching->id, $results->first()->id);
    }

    #[Test]
    public function show_returns_the_check_response_from_the_gateway()
    {
        $nfse = Nfse::factory()->queued()->create();

        Http::fake([
            'platform.notaas.com.br/*' => Http::response(['status' => 'issued', 'numeroNfe' => '00001'], 200),
        ]);

        $response = $this->service()->show(NfseServiceDTO::fromArray(['invoice_id' => $nfse->invoice_id]));

        $this->assertSame('00001', $response->numeroNfe);
    }

    #[Test]
    public function show_fails_validation_for_unknown_invoice()
    {
        $this->expectException(ValidationException::class);
        $this->service()->show(NfseServiceDTO::fromArray(['invoice_id' => 'inv_does_not_exist']));
    }

    #[Test]
    public function cancel_calls_the_gateway_without_throwing_on_success()
    {
        $nfse = Nfse::factory()->issued()->create();

        Http::fake([
            'platform.notaas.com.br/api/v1/cancelar' => Http::response([], 200),
        ]);

        $this->service()->cancel(NfseServiceDTO::fromArray(['invoice_id' => $nfse->invoice_id]));

        Http::assertSent(fn ($request) => $request['invoiceId'] === $nfse->invoice_id);
    }

    #[Test]
    public function queue_persists_a_new_nfse_row_using_the_invoice_id_returned_by_the_gateway()
    {
        $payment = Payment::factory()->create();

        Http::fake([
            'platform.notaas.com.br/api/v1/emitir' => Http::response([
                'queued' => true,
                'invoiceId' => 'inv_returned_by_gateway',
                'status' => 'queued',
            ], 200),
        ]);

        $this->service()->queue(NfseServiceDTO::fromArray([
            'payment_id' => $payment->id,
            'doc' => '52998224725',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'Contrato de prestação de serviços',
        ]));

        $this->assertDatabaseHas('nfes', [
            'invoice_id' => 'inv_returned_by_gateway',
            'payment_id' => $payment->id,
        ]);
    }

    #[Test]
    public function queue_fails_validation_without_a_valid_document()
    {
        $payment = Payment::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service()->queue(NfseServiceDTO::fromArray([
            'payment_id' => $payment->id,
            'doc' => '11111111111',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'desc',
        ]));
    }
}
