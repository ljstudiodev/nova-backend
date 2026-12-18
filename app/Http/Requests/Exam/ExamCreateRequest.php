<?php

namespace App\Http\Requests\Exam;

use App\Enums\RoleNames;
use App\Models\Exam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Node;
use App\Models\Course;
use App\Policies\UserPolicy;
use App\Policies\NodePolicy;
use App\Policies\CoursePolicy;

class ExamCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Exam::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                Rule::unique('exams')
                    ->where(function ($query) {
                        return $query->where('course_id', $this->course_id);
                    })
            ],
            'description' => 'required|string',
            'created_by' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by')),
            ],
            'node_id' => [
                'required_without:course_id',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'nodes', 'id', NodePolicy::class, Node::class, $this->input('node_id')),
                'nullable',
                'prohibits:course_id',
            ],
            'course_id' => [
                'required_without:node_id',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id')),
                'nullable',
                Rule::unique('exams')
                    ->where(function ($query) {
                        return $query->where('name', $this->name);
                    }),
                'prohibits:node_id',
            ],
            'duration_minutes' => 'required|integer',
            'passing_score' => 'required|numeric',
            'max_attempts' => 'required|integer',
            'is_active' => 'required|boolean',
        ];
    }

    protected function prepareForValidation(){
        $this->merge([
            'created_by' => Auth::id(),
        ]);
    }
}
