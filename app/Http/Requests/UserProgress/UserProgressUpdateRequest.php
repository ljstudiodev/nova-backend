<?php

namespace App\Http\Requests\UserProgress;

use App\Models\UserProgress;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Rules\UniqueCompositeRule;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Lesson;
use App\Policies\UserProgressPolicy;
use App\Policies\UserPolicy;
use App\Policies\LessonPolicy;

class UserProgressUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(UserProgressRepositoryInterface $repository): bool
    {
        $userProgress = $repository->getUserProgressById($this->route('id'));

        if (!$this->user()->can('update', $userProgress)) {
            return false;
        }

        $lessonId = filter_var($this->input('lesson_id'), FILTER_VALIDATE_INT);

        if ($lessonId === false) {
            return true;
        }

        return $this->user()->can('create', [UserProgress::class, app(LessonRepositoryInterface::class)->findLessonByIdWithTrashed($lessonId)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'user_progress', 'id', UserProgressPolicy::class, UserProgress::class, $this->input('id'))],
            'user_id' => [
                'sometimes',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
                new UniqueCompositeRule('user_progress', ['user_id', 'lesson_id'], $this->route('id'))
            ],
            'lesson_id' => [
                'sometimes',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'lessons', 'id', LessonPolicy::class, Lesson::class, $this->input('lesson_id')),
                new UniqueCompositeRule('user_progress', ['user_id', 'lesson_id'], $this->route('id'))
            ],
            'progress_time' => 'sometimes|nullable|integer',
            'is_completed' => 'sometimes|boolean',
            'completed_at' => 'missing',
        ];
    }
}
