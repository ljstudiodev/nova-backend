<?php

namespace App\Validators\Actions;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class PurchaseValidator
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
            'purchase_value' => 'required|numeric',
            'purchase_xml' => [
                'required',
                'file',
                'max:2048',
                'mimes:xml',
                function ($attribute, $value, $fail) {
                    $content = file_get_contents($value->getRealPath());

                    libxml_use_internal_errors(true);

                    $parsed = simplexml_load_string($content);

                    if ($parsed === false) {
                        $errors = collect(libxml_get_errors())
                            ->map(fn($e) => trim($e->message))
                            ->join(', ');

                        libxml_clear_errors();
                        $fail("$attribute contains invalid XML: $errors");
                    }

                    libxml_use_internal_errors(false);
                }
            ],
        ]);
    }
}
