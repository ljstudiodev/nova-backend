<?php

namespace App\Http\Requests\Exam;

use App\Enums\RoleNames;
use App\Models\Exam;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExamDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamRepositoryInterface $repository): bool
    {
        $exam = $repository->getExamById($this->route('id'));
        return $this->user()->can('delete', $exam);
    }
}
