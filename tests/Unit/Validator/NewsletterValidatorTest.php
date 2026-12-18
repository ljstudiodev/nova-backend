<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\NewsletterServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\User;
use App\Validators\NewsletterValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterValidatorTest extends TestCase
{
    private NewsletterValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new NewsletterValidator();
    }

    private function listDto(array $data = []): NewsletterServiceDTO
    {
        return NewsletterServiceDTO::fromArray(array_merge(
            ['subscriber_id' => User::factory()->create()->id],
            $data
        ));
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = $this->listDto(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = $this->listDto(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = $this->listDto(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = $this->listDto(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_requires_subscriber_id_on_list()
    {
        $dto = NewsletterServiceDTO::fromArray(['perPage' => 10]);

        try {
            $this->validator->validate(CrudRules::GET, $dto);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertSame([$this->missingRequiredField('subscriber_id')], $e->errors()['subscriber_id']);
        }
    }

    #[Test]
    public function it_rejects_unknown_subscriber_id_on_list()
    {
        $dto = NewsletterServiceDTO::fromArray(['subscriber_id' => 999999]);

        try {
            $this->validator->validate(CrudRules::GET, $dto);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertSame([$this->invalidFieldMessage('subscriber_id')], $e->errors()['subscriber_id']);
        }
    }

    #[Test]
    public function it_does_not_require_subscriber_id_on_create()
    {
        $dto = NewsletterServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'title' => 'Title',
            'content' => 'Content',
            'is_active' => true,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }
}
