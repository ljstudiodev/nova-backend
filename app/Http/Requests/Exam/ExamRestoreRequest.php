<?php

namespace App\Http\Requests\Exam;

use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class ExamRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(ExamRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getExamByIdWithTrashed($this->route('id')));
    }
}
