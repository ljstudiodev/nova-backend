<?php

namespace App\Http\Requests\Group;

use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class GroupShowRequest extends FormRequest
{
    public function authorize(GroupRepositoryInterface $repository): bool
    {
        $group = $repository->getGroupById($this->route('id'));
        return $this->user()->can('show', $group);
    }

}
