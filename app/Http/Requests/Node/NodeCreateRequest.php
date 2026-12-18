<?php

namespace App\Http\Requests\Node;

use App\Models\Node;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Course;
use App\Policies\CoursePolicy;

class NodeCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Node::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'course_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id'))],
            'order' => 'sometimes|integer|min:0'
        ];
    }
}
