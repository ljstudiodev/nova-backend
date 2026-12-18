<?php

namespace App\Http\Requests\ExamAttempt;

use App\Repositories\Contracts\Exam\ExamAttemptRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class ExamAttemptRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(ExamAttemptRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getExamAttemptByIdWithTrashed($this->route('id')));
    }
}
