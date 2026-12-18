<?php

namespace App\Http\Requests\AchievementCriteria;

use App\Enums\AchievementMetrics;
use App\Models\AchievementCriteria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Training;
use App\Models\Trail;
use App\Models\Exam;
use App\Models\Course;
use App\Models\Achievement;
use App\Policies\TrainingPolicy;
use App\Policies\TrailPolicy;
use App\Policies\ExamPolicy;
use App\Policies\CoursePolicy;
use App\Policies\AchievementPolicy;

class AchievementCriteriaUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', AchievementCriteria::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'achievement_id' => [
                'sometimes',
                ExistsWithTrashedRule::make($this->user(),
                    'achievements', 'id', AchievementPolicy::class, Achievement::class, $this->input('achievement_id')),],
            'metric' => ['sometimes','string', new Enum(AchievementMetrics::class)],
            'course_id' => [
                'sometimes',
                'nullable',
                ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id'))
            ],
            'trail_id' => [
                'sometimes',
                'nullable',
                ExistsWithTrashedRule::make($this->user(), 'trails', 'id', TrailPolicy::class, Trail::class, $this->input('trail_id'))
            ],
            'training_id' => [
                'sometimes',
                'nullable',
                ExistsWithTrashedRule::make($this->user(), 'trainings', 'id', TrainingPolicy::class, Training::class, $this->input('training_id'))
            ],
            'exam_id' => [
                'sometimes',
                'nullable',
                ExistsWithTrashedRule::make($this->user(), 'exams', 'id', ExamPolicy::class, Exam::class, $this->input('exam_id'))
            ],
            'target_value' => 'sometimes|integer',
        ];
    }
}
