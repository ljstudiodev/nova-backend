<?php

namespace App\Http\Requests\Lesson;

use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Node;
use App\Policies\NodePolicy;

class LessonCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Lesson::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'node_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'nodes', 'id', NodePolicy::class, Node::class, $this->input('node_id'))],
            'order' => 'sometimes|integer|min:0'
        ];
    }
}
