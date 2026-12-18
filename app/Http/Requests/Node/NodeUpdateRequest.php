<?php

namespace App\Http\Requests\Node;

use App\Models\Node;
use App\Repositories\Contracts\NodeRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Course;
use App\Policies\CoursePolicy;

class NodeUpdateRequest extends FormRequest
{
    public function authorize(NodeRepositoryInterface $repository): bool
    {
        $node = $repository->getNodeById($this->route('id'));
        return $this->user()->can('update', $node);
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string',
            'course_id' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id'))],
            'order' => 'sometimes|integer|min:0'
        ];
    }
}
