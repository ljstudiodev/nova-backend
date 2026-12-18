<?php

namespace App\Validators\Actions;

use App\Models\Course;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class CourseCreatedValidator
{
    public function validate(array $content){
        Validator::validate($content, [
            'course' => [
                'required',
                function ($attribute, $value, $fail) {
                    $items = is_array($value) ? $value : [$value];

                    foreach ($items as $item) {
                        if (!$item instanceof Course) {
                            $fail("$attribute must be an instance of Course.");
                            return;
                        }
                    }
                }
            ],
            'action_url' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (!Route::has($value)) {
                        $fail("$attribute is not a valid route.");
                    }
                }
            ],
        ]);
    }
}
