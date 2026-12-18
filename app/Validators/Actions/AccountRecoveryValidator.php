<?php

namespace App\Validators\Actions;

use Illuminate\Support\Facades\Validator;

class AccountRecoveryValidator
{
    public function validate(array $content): void{
        Validator::validate($content, [
            'recovery_token' => 'required|string',
            'action_url' => 'required|url',
        ]);
    }
}
