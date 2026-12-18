<?php

namespace Tests\Unit\Validator;

use App\Actions\Implementation\NotificationActions\NfseCanceledAction;
use App\Actions\Implementation\NotificationActions\NfseDocReadyAction;
use App\Actions\Implementation\NotificationActions\NfseErrorAction;
use App\Actions\Implementation\NotificationActions\NfseIssuedAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Models\User;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseNotificationValidatorTest extends TestCase
{
    private function validator(): NfseNotificationValidator
    {
        return new NfseNotificationValidator();
    }

    #[Test]
    public function it_passes_issued_validation_with_matching_action_and_content()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseIssuedAction::class),
            'content' => [
                'subject' => 'Nfse issued',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'chNFSe' => '4321000001234',
                'nNFSe' => '00001',
            ],
        ]);

        $this->validator()->validate($dto, NfseWebhookValidators::ISSUED);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_issued_validation_when_action_class_belongs_to_another_event()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseCanceledAction::class),
            'content' => [
                'subject' => 'Nfse issued',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'chNFSe' => '4321000001234',
                'nNFSe' => '00001',
            ],
        ]);

        $this->expectException(ValidationException::class);
        $this->validator()->validate($dto, NfseWebhookValidators::ISSUED);
    }

    #[Test]
    public function it_fails_canceled_validation_without_required_content_fields()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseCanceledAction::class),
            'content' => [
                'subject' => 'Nfse canceled',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
            ],
        ]);

        $this->expectException(ValidationException::class);
        $this->validator()->validate($dto, NfseWebhookValidators::CANCELED);
    }

    #[Test]
    public function it_passes_canceled_validation_with_all_required_content_fields()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseCanceledAction::class),
            'content' => [
                'subject' => 'Nfse canceled',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'numeroNfse' => '00001',
                'canceledAt' => '2026-03-12T19:00:00Z',
            ],
        ]);

        $this->validator()->validate($dto, NfseWebhookValidators::CANCELED);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_passes_doc_ready_validation_with_valid_pdf_binary()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseDocReadyAction::class),
            'content' => [
                'subject' => 'Nfse documents_ready',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'nfse_binary' => '%PDF-1.4 fake',
            ],
        ]);

        $this->validator()->validate($dto, NfseWebhookValidators::DOC_READY);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_doc_ready_validation_when_binary_is_not_a_pdf()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseDocReadyAction::class),
            'content' => [
                'subject' => 'Nfse documents_ready',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'nfse_binary' => '<html>error</html>',
            ],
        ]);

        $this->expectException(ValidationException::class);
        $this->validator()->validate($dto, NfseWebhookValidators::DOC_READY);
    }

    #[Test]
    public function it_passes_error_validation_with_string_error_code()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseErrorAction::class),
            'content' => [
                'subject' => 'Nfse error',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'errorCode' => 'ERR_INVALID_DOC',
                'errorMessage' => 'CNPJ inválido',
            ],
        ]);

        $this->validator()->validate($dto, NfseWebhookValidators::ERROR);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_when_user_notifiable_is_not_a_user_instance()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => [],
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseErrorAction::class),
            'content' => [
                'subject' => 'Nfse error',
                'action_url' => 'https://example.com/payments/tx_1',
                'nfse_value' => 5000,
                'errorCode' => 'ERR_001',
                'errorMessage' => 'Falha',
            ],
        ]);

        $this->expectException(ValidationException::class);
        $this->validator()->validate($dto, NfseWebhookValidators::ERROR);
    }
}
