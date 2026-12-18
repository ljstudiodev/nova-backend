<?php

namespace App\Http\Requests\ExamAttempt;

use App\Enums\RoleNames;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Repositories\Contracts\Exam\ExamAttemptRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExamAttemptDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamAttemptRepositoryInterface $repository): bool
    {
        $examAttempt = $repository->getExamAttemptById($this->route('id'));
        return $this->user()->can('delete', $examAttempt);
    }
}
