<?php

namespace Tests\Unit\Rules;

use App\Rules\CnpjOrCpfRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CnpjOrCpfRuleTest extends TestCase
{
    private function getErrors(mixed $value): array
    {
        $errors = [];
        (new CnpjOrCpfRule())->validate('doc', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_valid_cpf()
    {
        $this->assertEmpty($this->getErrors('52998224725'));
    }

    #[Test]
    public function it_passes_for_valid_cpf_with_mask()
    {
        $this->assertEmpty($this->getErrors('529.982.247-25'));
    }

    #[Test]
    public function it_passes_for_valid_cnpj()
    {
        $this->assertEmpty($this->getErrors('11222333000181'));
    }

    #[Test]
    public function it_passes_for_valid_cnpj_with_mask()
    {
        $this->assertEmpty($this->getErrors('11.222.333/0001-81'));
    }

    #[Test]
    public function it_fails_for_cpf_with_repeated_digits()
    {
        $errors = $this->getErrors('11111111111');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('is not a valid CPF or CNPJ', $errors[0]);
    }

    #[Test]
    public function it_fails_for_cnpj_with_repeated_digits()
    {
        $this->assertNotEmpty($this->getErrors('11111111111111'));
    }

    #[Test]
    public function it_fails_for_cpf_with_wrong_check_digit()
    {
        $this->assertNotEmpty($this->getErrors('52998224700'));
    }

    #[Test]
    public function it_fails_for_cnpj_with_wrong_check_digit()
    {
        $this->assertNotEmpty($this->getErrors('11222333000100'));
    }

    #[Test]
    public function it_fails_for_wrong_length()
    {
        $this->assertNotEmpty($this->getErrors('12345'));
    }
}
