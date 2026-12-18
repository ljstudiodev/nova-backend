<?php

namespace App\Http\Requests\Exam;

use App\Models\Exam;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class ExamShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamRepositoryInterface $repository): bool
    {
        $exam = $repository->getExamById($this->route('id'));
        return $this->user()->can('show', $exam);
    }
}
