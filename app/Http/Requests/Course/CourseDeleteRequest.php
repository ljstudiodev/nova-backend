<?php

namespace App\Http\Requests\Course;

use App\Enums\OrderDirection;
use App\Models\Course;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CourseDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CourseRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getCourseById($this->route('id')));
    }
}
