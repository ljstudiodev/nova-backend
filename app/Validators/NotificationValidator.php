<?php

namespace App\Validators;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Rules\IsInstanceOfRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;

class NotificationValidator
{
    private array $rules;
    public function __construct(){
        $this->rules = [
            'userNotifiable' => [
                'required',
                function ($attribute, $value, $fail) {
                    $items = is_array($value) ? $value : [$value];

                    foreach ($items as $item) {
                        if (!$item instanceof User) {
                            $fail("$attribute must be an instance of User.");
                            return;
                        }
                    }
                }
            ],
            'channels' => [
                'required',
                'array'
            ],
            'channels.*' => [
                new Enum(NotificationChannel::class)
            ],
            'actionClass' => [
                'required',
                new IsInstanceOfRule(NotificationActionInterface::class)
            ],
        ];
    }

    public function validate(NotificationServiceDTO $dto){
        Validator::make($dto->toArray(), $this->rules)->validate();
    }
}
