<?php

namespace App\Http\Requests\Lesson;

use App\Enums\AllowedMimeTypes;
use App\Models\Lesson;
use App\Repositories\Contracts\LessonRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Node;
use App\Policies\NodePolicy;

class LessonUpdateRequest extends FormRequest
{
    public function authorize(LessonRepositoryInterface $repository): bool
    {
        $lesson = $repository->getLessonById($this->route('id'));
        return $this->user()->can('update', $lesson);
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string',
            'node_id' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'nodes', 'id', NodePolicy::class, Node::class, $this->input('node_id'))],
            'order' => 'sometimes|integer|min:0',
            'remove_thumbnail' => 'sometimes|boolean',
            'remove_video' => 'sometimes|boolean',
            'attachment_to_delete_ids' => ['sometimes', 'nullable', 'array'],
            'attachment_to_delete_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('lesson_attachments', 'id')->where('lesson_id', $this->route('id'))->whereNull('deleted_at'),
            ],
            'attachments' => 'sometimes|array',
            'attachments.*' => 'string',
        ];
    }
}
