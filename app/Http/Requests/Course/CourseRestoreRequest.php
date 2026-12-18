<?php

namespace App\Http\Requests\Course;

use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class CourseRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o curso pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(CourseRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getCourseByIdWithTrashed($this->route('id')));
    }
}
