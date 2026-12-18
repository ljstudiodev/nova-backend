<?php

namespace App\Validators\Actions;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class LoginNewDeviceValidator
{
    public function validate(array $content){
        Validator::validate($content, [
            'action_url' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (!Route::has($value)) {
                        $fail("$attribute is not a valid route.");
                    }
                }
            ],
            'ip_address' => 'required|ip',
        ]);
    }
}
