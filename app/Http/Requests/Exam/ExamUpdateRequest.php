<?php

namespace App\Http\Requests\Exam;

use App\Models\Exam;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class ExamUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamRepositoryInterface $repository): bool
    {
        return $this->user()->can('update', $repository->getExamById($this->route('id')));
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
                'sometimes',
                'string',
                Rule::unique('exams')
                    ->ignore($this->route('id'))
                    ->where(function ($query) {
                        return $query->where('course_id', $this->course_id);
                    })
            ],
            'description' => 'sometimes|string',
            'created_by' => [
                'sometimes',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by')),
            ],
            'node_id' => [
                'missing',
            ],
            'course_id' => [
                'missing',
            ],
            'duration_minutes' => 'sometimes|integer',
            'passing_score' => 'sometimes|numeric',
            'max_attempts' => 'sometimes|integer',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
