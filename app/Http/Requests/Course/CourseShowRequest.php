<?php

namespace App\Http\Requests\Course;

use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use App\Traits\MergesContentVisibility;
use Illuminate\Foundation\Http\FormRequest;

class CourseShowRequest extends FormRequest
{
    use MergesContentVisibility;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CourseRepositoryInterface $repository): bool
    {
        $course = $repository->getCourseById($this->route('id'));
        return $this->user()->can('show', $course);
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
