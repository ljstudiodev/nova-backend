<?php

namespace App\Http\Requests\Lesson;

use App\Repositories\Contracts\LessonRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class LessonRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(LessonRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getLessonByIdWithTrashed($this->route('id')));
    }
}
