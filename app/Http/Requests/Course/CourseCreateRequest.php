<?php

namespace App\Http\Requests\Course;

use App\Actions\Contracts\ResolveCourseSupervisorActionInterface;
use App\Enums\RoleNames;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Training;
use App\Policies\UserPolicy;
use App\Policies\TrainingPolicy;
use App\Policies\CoursePolicy;

class CourseCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Course::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:courses,name',
            'training_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'trainings', 'id', TrainingPolicy::class, Training::class, $this->input('training_id'))],
            'created_by' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by'))],
            'instructor_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('instructor_id'))],
            'supervisor_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('supervisor_id'))],
            'certificate_validity_months' => 'sometimes|nullable|integer|min:1',
            'course_dependency_id' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_dependency_id'))],
            'price' => 'required|integer',
            'workload' => 'required|integer|min:0',
            'is_active' => 'prohibited',
        ];
    }

    protected function prepareForValidation(){
        if (Auth::user()->hasRole(RoleNames::TRAINER->value) &&
            !Auth::user()->customer_id &&
            !Auth::user()->tenant_id
        ){
            $this->merge([
                'instructor_id' => Auth::id(),
                'supervisor_id' => Auth::id(),
            ]);
        }  elseif (Auth::user()->hasRole(RoleNames::TRAINER->value)) {
            $action = app(ResolveCourseSupervisorActionInterface::class);
            $this->merge([
                'instructor_id' => Auth::id(),
                'supervisor_id' => $action->execute($this->user()),
            ]);
        }

        $this->merge([
            'created_by' => Auth::id(),
        ]);

        if (empty($this->input('workload'))){
            $this->merge([
                'workload' => 0
            ]);
        }
    }
}
