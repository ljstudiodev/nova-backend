<?php

namespace App\Http\Requests\Course;

use App\Enums\ContentVisibility;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicCourseShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(CourseRepositoryInterface::class)->getCourseById($this->route('id'))->is_active;
    }

    public function rules(): array
    {
        return [
                'content_visibility' => ['sometimes', Rule::enum(ContentVisibility::class)],
        ];
    }

    protected function prepareForValidation()
    {
        // Sem usuario para saber quem ve: somente o conteudo global
        $this->merge([
            'content_visibility' => ContentVisibility::GLOBAL->value,
        ]);
    }

    protected function failedAuthorization()
    {
        throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())
            ->setModel(\App\Models\Course::class, [$this->route('id')]);
    }
}
