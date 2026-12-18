<?php

namespace App\Http\Requests\UserProgress;

use App\Models\Lesson;
use App\Models\UserProgress;
use App\Repositories\Contracts\LessonRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Policies\LessonPolicy;

class UserProgressCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $lessonId = filter_var($this->input('lesson_id'), FILTER_VALIDATE_INT);
        $lesson = $lessonId === false ? null : app(LessonRepositoryInterface::class)->findLessonByIdWithTrashed($lessonId);

        return $this->user()->can('create', [UserProgress::class, $lesson]);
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
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
                 Rule::unique('user_progress')->where(function ($query){
                     return $query->where('lesson_id', $this->lesson_id);
                 })
            ],
            'lesson_id' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'lessons', 'id', LessonPolicy::class, Lesson::class, $this->input('lesson_id')),
                Rule::unique('user_progress')->where(function ($query){
                    return $query->where('user_id', $this->user_id);
                })
            ],
            'progress_time' => 'sometimes|nullable|integer',
            'is_completed' => 'sometimes|nullable|boolean',
            'is_complete' => 'prohibited',
            'completed_at' => 'prohibited',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'user_id' => Auth::id(),
        ]);
    }
}
