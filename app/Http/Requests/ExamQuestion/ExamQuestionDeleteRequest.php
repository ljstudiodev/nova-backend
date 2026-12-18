<?php

namespace App\Http\Requests\ExamQuestion;

use App\Enums\OrderDirection;
use App\Enums\QuestionTypes;
use App\Enums\RoleNames;
use App\Models\ExamQuestion;
use App\Repositories\Contracts\Exam\ExamQuestionRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ExamQuestionDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamQuestionRepositoryInterface $repository): bool
    {
        $examQuestion = $repository->getExamQuestionById($this->route('id'));
        return $this->user()->can('delete', $examQuestion);
    }
}
