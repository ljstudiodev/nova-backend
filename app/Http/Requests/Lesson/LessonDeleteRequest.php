<?php

namespace App\Http\Requests\Lesson;

use App\Models\Lesson;
use App\Repositories\Contracts\LessonRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class LessonDeleteRequest extends FormRequest
{
    public function authorize(LessonRepositoryInterface $repository): bool
    {
        $lesson = $repository->getLessonById($this->route('id'));
        return $this->user()->can('delete', $lesson);
    }
}
