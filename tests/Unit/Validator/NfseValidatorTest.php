<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Payment;
use App\Validators\Nfe\NfseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseValidatorTest extends TestCase
{
    #[Test]
    public function it_passes_create_validation_with_all_required_fields()
    {
        $payment = Payment::factory()->create();

        $dto = NfseServiceDTO::fromArray([
            'payment_id' => $payment->id,
            'doc' => '52998224725',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'Contrato de prestação de serviços',
        ]);

        (new NfseValidator())->validate(CrudRules::CREATE, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_create_validation_without_payment_id()
    {
        $dto = NfseServiceDTO::fromArray([
            'doc' => '52998224725',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'desc',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_fails_create_validation_with_invalid_doc()
    {
        $payment = Payment::factory()->create();

        $dto = NfseServiceDTO::fromArray([
            'payment_id' => $payment->id,
            'doc' => '11111111111',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'desc',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_fails_create_validation_when_invoice_id_is_present()
    {
        $payment = Payment::factory()->create();

        $dto = NfseServiceDTO::fromArray([
            'invoice_id' => 'inv_abc123',
            'payment_id' => $payment->id,
            'doc' => '52998224725',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'desc',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_passes_get_one_validation_for_existing_invoice()
    {
        $nfse = \App\Models\Nfse::factory()->create();

        $dto = NfseServiceDTO::fromArray(['invoice_id' => $nfse->invoice_id]);

        (new NfseValidator())->validate(CrudRules::GET_ONE, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_get_one_validation_for_nonexistent_invoice()
    {
        $dto = NfseServiceDTO::fromArray(['invoice_id' => 'inv_does_not_exist']);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET_ONE, $dto);
    }

    #[Test]
    public function it_passes_get_validation_with_no_filters()
    {
        $dto = NfseServiceDTO::fromArray([]);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_passes_get_validation_with_valid_status_filter()
    {
        $dto = NfseServiceDTO::fromArray(['status' => 'issued']);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_get_validation_with_invalid_status_filter()
    {
        $dto = NfseServiceDTO::fromArray(['status' => 'not_a_real_status']);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_passes_get_validation_with_an_array_of_valid_statuses()
    {
        $dto = NfseServiceDTO::fromArray(['status' => ['issued', 'canceled']]);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_get_validation_when_status_array_contains_an_invalid_value()
    {
        $dto = NfseServiceDTO::fromArray(['status' => ['issued', 'not_a_real_status']]);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_passes_get_validation_with_a_single_integer_invoice_id()
    {
        $dto = NfseServiceDTO::fromArray(['invoice_id' => 1]);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_passes_get_validation_with_an_array_of_integer_invoice_ids()
    {
        $dto = NfseServiceDTO::fromArray(['invoice_id' => [1, 2]]);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_get_validation_when_invoice_id_is_not_an_integer()
    {
        $dto = NfseServiceDTO::fromArray(['invoice_id' => 'abc']);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_fails_get_validation_when_invoice_id_array_contains_a_non_integer()
    {
        $dto = NfseServiceDTO::fromArray(['invoice_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_passes_get_validation_with_a_single_integer_payment_id()
    {
        $dto = NfseServiceDTO::fromArray(['payment_id' => 1]);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_passes_get_validation_with_an_array_of_integer_payment_ids()
    {
        $dto = NfseServiceDTO::fromArray(['payment_id' => [1, 2]]);

        (new NfseValidator())->validate(CrudRules::GET, $dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_get_validation_when_payment_id_is_not_an_integer()
    {
        $dto = NfseServiceDTO::fromArray(['payment_id' => 'abc']);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_fails_get_validation_when_payment_id_array_contains_a_non_integer()
    {
        $dto = NfseServiceDTO::fromArray(['payment_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        (new NfseValidator())->validate(CrudRules::GET, $dto);
    }
}
