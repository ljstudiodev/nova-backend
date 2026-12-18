<?php

namespace App\Validators\Actions;

use App\Models\Newsletter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class NewsletterPublishedValidator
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
            'newsletter' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (!$value instanceof Newsletter) {
                        $fail("$attribute must be an instance of Newsletter.");
                    }
                }
            ]
        ]);
    }
}
