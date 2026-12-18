<?php

namespace App\Http\Requests\Lesson;

use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Traits\MergesContentVisibility;
use Illuminate\Foundation\Http\FormRequest;

class LessonShowRequest extends FormRequest
{
    use MergesContentVisibility;

    public function authorize(LessonRepositoryInterface $repository): bool
    {
        $lesson = $repository->getLessonById($this->route('id'));
        return $this->user()->can('show', $lesson);
    }

    public function rules(): array{
        return [
            'tenant_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'customer_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
        ] + $this->contentVisibilityRules();
    }

    protected function prepareForValidation(){
        $this->mergeContentVisibility();
    }
}
