<?php

namespace App\Validators\Nfe;

use App\Actions\Implementation\NotificationActions\NfseCanceledAction;
use App\Actions\Implementation\NotificationActions\NfseDocReadyAction;
use App\Actions\Implementation\NotificationActions\NfseErrorAction;
use App\Actions\Implementation\NotificationActions\NfseIssuedAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Models\User;
use App\Rules\IsInstanceOfRule;
use App\Rules\IsValidPdfRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NfseNotificationValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[NfseWebhookValidators::ISSUED->value] = [
            'userNotifiable' => [
                'required',
                new IsInstanceOfRule(User::class)
            ],
            'channels' => [
                'required',
                'array'
            ],
            'channels.*' => [
                Rule::in(NotificationChannel::toArray())
            ],
            'actionClass' => [
                'required',
                new IsInstanceOfRule(NfseIssuedAction::class)
            ],
            'content' => 'required|array',
            'content.subject' => 'required|string',
            'content.action_url' => 'required|url',
            'content.nfse_value' => 'required|numeric',
            'content.chNFSe' => 'required|string',
            'content.nNFSe' => 'required|string'
        ];
        $this->rules[NfseWebhookValidators::CANCELED->value] = [
            'userNotifiable' => [
                'required',
                new IsInstanceOfRule(User::class)
            ],
            'channels' => [
                'required',
                'array'
            ],
            'channels.*' => [
                Rule::in(NotificationChannel::toArray())
            ],
            'actionClass' => [
                'required',
                new IsInstanceOfRule(NfseCanceledAction::class)
            ],
            'content' => 'required|array',
            'content.subject' => 'required|string',
            'content.action_url' => 'required|url',
            'content.nfse_value' => 'required|numeric',
            'content.numeroNfse' => 'required|string',
            'content.canceledAt' => 'required|date'
        ];
        $this->rules[NfseWebhookValidators::DOC_READY->value] = [
            'userNotifiable' => [
                'required',
                new IsInstanceOfRule(User::class)
            ],
            'channels' => [
                'required',
                'array'
            ],
            'channels.*' => [
                Rule::in(NotificationChannel::toArray())
            ],
            'actionClass' => [
                'required',
                new IsInstanceOfRule(NfseDocReadyAction::class)
            ],
            'content' => 'required|array',
            'content.subject' => 'required|string',
            'content.action_url' => 'required|url',
            'content.nfse_value' => 'required|numeric',
            'content.nfse_binary' => [
                'required',
                new IsValidPdfRule()
            ]
        ];
        $this->rules[NfseWebhookValidators::ERROR->value] = [
            'userNotifiable' => [
                'required',
                new IsInstanceOfRule(User::class)
            ],
            'channels' => [
                'required',
                'array'
            ],
            'channels.*' => [
                Rule::in(NotificationChannel::toArray())
            ],
            'actionClass' => [
                'required',
                new IsInstanceOfRule(NfseErrorAction::class)
            ],
            'content' => 'required|array',
            'content.subject' => 'required|string',
            'content.action_url' => 'required|url',
            'content.nfse_value' => 'required|numeric',
            'content.errorCode' => 'required|string',
            'content.errorMessage' => 'required|string',
        ];
    }

    public function validate(NotificationServiceDTO $dto, NfseWebhookValidators $validator): void{
        Validator::make($dto->toArray(), $this->rules[$validator->value])->validate();
    }
}
