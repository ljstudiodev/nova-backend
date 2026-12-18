<?php

namespace App\Http\Requests\ExamQuestion;

use App\Repositories\Contracts\Exam\ExamQuestionRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class ExamQuestionRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(ExamQuestionRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getExamQuestionByIdWithTrashed($this->route('id')));
    }
}
