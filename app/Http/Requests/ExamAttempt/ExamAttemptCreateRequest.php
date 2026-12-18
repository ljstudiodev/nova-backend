<?php

namespace App\Http\Requests\ExamAttempt;

use App\Models\ExamAttempt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Exam;
use App\Policies\UserPolicy;
use App\Policies\ExamPolicy;

class ExamAttemptCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', ExamAttempt::class);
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
                'required',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
            ],
            'exam_id' => [
                'required',
                ExistsWithTrashedRule::make($this->user(), 'exams', 'id', ExamPolicy::class, Exam::class, $this->input('exam_id')),
            ],
            'attempt_number' => 'prohibited',
            'score' => 'prohibited',
            'passed' => 'prohibited',
            'answers' => 'required|json',
            'started_at' => 'required|date',
            'completed_at' => 'sometimes|nullable|date',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'user_id' => Auth::id(),
        ]);
    }
}
