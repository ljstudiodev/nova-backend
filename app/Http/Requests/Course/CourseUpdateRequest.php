<?php

namespace App\Http\Requests\Course;

use App\Enums\RoleNames;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Training;
use App\Models\Course;
use App\Policies\UserPolicy;
use App\Policies\TrainingPolicy;
use App\Policies\CoursePolicy;

class CourseUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CourseRepositoryInterface $repository): bool
    {
        return $this->user()->can('update', $repository->getCourseById($this->route('id')));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => [
                'sometimes',
                'string',
                Rule::unique('courses', 'name')
                    ->ignore($this->route('id')),
            ],
            'training_id' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'trainings', 'id', TrainingPolicy::class, Training::class, $this->input('training_id'))],
            'created_by' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by'))],
            'certificate_validity_months' => 'sometimes|nullable|integer|min:1',
            'remove_thumbnail' => 'sometimes|boolean',
            'remove_video_intro' => 'sometimes|boolean',
            'course_dependency_id' => ['sometimes', 'nullable', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_dependency_id'))],
            'price' => 'sometimes|integer',
            'workload' => 'sometimes|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ];

        if ($this->user()->hasRole(RoleNames::TRAINER->value)){
            $rules['instructor_id'] = 'missing';
            $rules['supervisor_id'] = 'missing';
        } else {
            $rules['instructor_id'] = ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('instructor_id'))];
            $rules['supervisor_id'] = ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('supervisor_id'))];
        }

        return $rules;
    }
}
