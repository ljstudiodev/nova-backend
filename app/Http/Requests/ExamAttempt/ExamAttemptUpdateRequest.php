<?php

namespace App\Http\Requests\ExamAttempt;

use App\Models\ExamAttempt;
use App\Repositories\Contracts\Exam\ExamAttemptRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class ExamAttemptUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamAttemptRepositoryInterface $repository): bool
    {
        $examAttempt = $repository->getExamAttemptById($this->route('id'));
        return $this->user()->can('update', $examAttempt);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'sometimes',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
            ],
            'exam_id' => [
                'missing',
            ],
            'attempt_number' => 'missing',
            'score' => 'missing',
            'passed' => 'missing',
            'answers' => 'sometimes|json',
            'started_at' => 'sometimes|date',
            'completed_at' => 'sometimes|nullable|date',
        ];
    }
}
