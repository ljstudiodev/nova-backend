<?php

namespace Tests\Unit\Service;

use App\Actions\Contracts\PaymentsActionInterface;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Response\Payment\PaymentCreateAuthorizeResponseDTO;
use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentStatus;
use App\Jobs\PaymentCheckStatusJob;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Implementation\Payment\PaymentCardService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Tests\TestCase;

class PaymentCardServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
    }

    #[Test]
    public function it_creates_the_authorization_persists_the_gateway_ids_and_dispatches_the_check_job()
    {
        Queue::fake();
        [$user, $course, $payment] = $this->authorizationScenario();
        $sent = null;

        $this->fakeAction(function (PaymentCreateAuthorizeServiceDTO $dto) use (&$sent) {
            $sent = $dto;

            return PaymentCreateAuthorizeResponseDTO::fromResponse((object) json_decode(json_encode([
                'status' => 'APPROVED', 'payment_id' => 'pay-1', 'transaction_id' => '316271069791801', 'brand' => 'MASTERCARD',
            ])));
        });

        $updates = [];
        $repository = $this->repository($payment, $updates);

        $result = ($this->make(PaymentCardService::class, $repository))
            ->createAuthorization($this->cardDto($user, $course, [], $payment));

        $orderId = sprintf('IE-%s-%d', app()->environment(), $payment->id);

        // o que chega na action: ids do banco, valor em centavos e cliente
        $this->assertSame($orderId, $sent->order_id);
        $this->assertSame(Uuid::uuid5(Uuid::NAMESPACE_URL, $orderId)->toString(), $sent->idempotency_key);
        $this->assertSame(6000, $sent->amount);
        $this->assertSame('BRL', $sent->currency);
        $this->assertSame('CREDIT', $sent->payment_method);
        $this->assertSame('INSTALL_NO_INTEREST', $sent->transaction_type);
        $this->assertSame(3, $sent->number_installments);
        $this->assertSame($user->name, $sent->customer_name);

        // dados do 3DS vão na cobrança
        $this->assertSame('xid-1', $sent->xid);
        $this->assertSame('cavv-1', $sent->ucaf);
        $this->assertSame('05', $sent->eci);
        $this->assertSame('2.2.0', $sent->tdsver);

        // o que foi gravado: order_id/idempotency antes da chamada, transaction_id depois
        $this->assertSame($orderId, $updates[0]->order_id);
        $this->assertSame('pay-1', $updates[1]->transaction_id);

        // o que volta para o controller: sem dado sensível do cartão
        $this->assertSame($payment->id, $result->id);
        $this->assertSame('pay-1', $result->transaction_id);
        $this->assertSame(PaymentStatus::PENDING, $result->status);
        $this->assertSame(PaymentCardBrand::MASTERCARD, $result->card_brand);
        $this->assertSame('1111', $result->card_last_digits);
        $this->assertSame('3', $result->installments);
        $this->assertStringNotContainsString('4111111111111111', json_encode($result));
        Queue::assertPushed(PaymentCheckStatusJob::class);
    }

    #[Test]
    public function it_sends_a_debit_payment_as_a_full_transaction()
    {
        Queue::fake();
        [$user, $course, $payment] = $this->authorizationScenario();
        $sent = null;

        $this->fakeAction(function (PaymentCreateAuthorizeServiceDTO $dto) use (&$sent) {
            $sent = $dto;

            return PaymentCreateAuthorizeResponseDTO::fromResponse((object) json_decode(json_encode(['status' => 'APPROVED', 'payment_id' => 'pay-2'])));
        });

        $updates = [];
        ($this->make(PaymentCardService::class, $this->repository($payment, $updates)))
            ->createAuthorization($this->cardDto($user, $course, ['payment_method' => 'DEBIT', 'installments' => 1], $payment));

        $this->assertSame('DEBIT', $sent->payment_method);
        $this->assertSame('FULL', $sent->transaction_type);
    }

    #[Test]
    public function it_does_not_persist_or_call_the_gateway_when_the_dto_is_invalid()
    {
        Queue::fake();
        $course = Course::factory()->create();

        $action = Mockery::mock(PaymentsActionInterface::class);
        $action->shouldNotReceive('createAuthorize');
        $this->app->instance(PaymentsActionInterface::class, $action);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        try {
            ($this->make(PaymentCardService::class, $repository))->createAuthorization(PaymentServiceDTO::fromArray([
                'user_id' => 99999, 'course_id' => $course->id, 'payment_method' => 'CREDIT', 'value_paid' => 6000,
            ]));
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            Queue::assertNothingPushed();
        }
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidAuthentications')]
    public function it_requires_a_matching_3ds_authentication(array $override)
    {
        [$user, $course] = $this->authorizationScenario();

        $action = Mockery::mock(PaymentsActionInterface::class);
        $action->shouldNotReceive('createAuthorize');
        $this->app->instance(PaymentsActionInterface::class, $action);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $this->expectException(BadRequestHttpException::class);
        ($this->make(PaymentCardService::class, $repository))->createAuthorization($this->cardDto($user, $course, $override));
    }

    public static function invalidAuthentications(): array
    {
        return [
            'sem md' => [['md' => null]],
            'md desconhecido' => [['md' => '00000000-0000-0000-0000-000000000000']],
            'outro valor' => [['value_paid' => 7000]],
            'outro cartão' => [['card_number' => '4000000000001000']],
        ];
    }

    private function authorizationScenario(): array
    {
        $user = User::factory()->create(['user_doc' => '529.982.247-25']);
        $course = Course::factory()->create();
        $payment = Payment::factory()->pending()->create(['transaction_id' => null]);

        return [$user, $course, $payment];
    }

    /** Cartão exige 3DS: cria a autenticação aprovada que corresponde ao DTO. */
    private function authentication(User $user, Course $course, array $override = [], ?Payment $payment = null): string
    {
        $attributes = array_merge([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'value_paid' => 6000,
            'payment_method' => 'CREDIT',
            'transaction_id' => null,
        ], $override);

        $authenticated = $payment ?? Payment::factory()->pending()->create($attributes);
        $authenticated->forceFill($attributes)->save();

        return \App\Models\PaymentAuthentication::create([
            'payment_id' => $authenticated->id,
            'md' => (string) \Illuminate\Support\Str::uuid(),
            'transaction_id' => (string) \Illuminate\Support\Str::uuid(),
            'status' => \App\Enums\Payment\Payment3DSStatus::AUTHENTICATED->value,
            'xid' => 'xid-1',
            'cavv' => 'cavv-1',
            'eci' => '05',
            'protocol' => '3DS2.2.0',
            'card_fingerprint' => hash_hmac('sha256', '4111111111111111', config('app.key')),
        ])->md;
    }

    private function cardDto(User $user, Course $course, array $override = [], ?Payment $payment = null): PaymentServiceDTO
    {
        return PaymentServiceDTO::fromArray(array_merge([
            'md' => $this->authentication($user, $course, \Illuminate\Support\Arr::only($override, ['payment_method']), $payment),
            'user_id' => $user->id,
            'course_id' => $course->id,
            'value_paid' => 6000,
            'payment_method' => 'CREDIT',
            'installments' => 3,
            'card_number' => '4111111111111111',
            'card_brand' => 'VISA',
            'card_expiration_month' => '12',
            'card_expiration_year' => '30',
            'card_cardholder_name' => 'ALUNO TESTE',
            'card_security_code' => '123',
        ], $override));
    }

    private function fakeAction(callable $callback): void
    {
        $action = Mockery::mock(PaymentsActionInterface::class);
        $action->shouldReceive('createAuthorize')->once()->andReturnUsing($callback);
        $this->app->instance(PaymentsActionInterface::class, $action);
    }

    /** Repositório em memória: create devolve o payment e update aplica os campos recebidos. */
    private function repository(Payment $payment, array &$updates): PaymentRepositoryInterface
    {
        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('create');
        $repository->shouldReceive('update')->andReturnUsing(function (Payment $model, PaymentRepositoryDTO $dto) use (&$updates) {
            $updates[] = $dto;
            foreach (array_filter($dto->toArray(), fn ($value) => $value !== null) as $key => $value) {
                $model->{$key} = $value;
            }

            return $model;
        });

        return $repository;
    }

    private function make(string $class, PaymentRepositoryInterface $repository)
    {
        return $this->app->makeWith($class, ['paymentRepository' => $repository]);
    }
}
