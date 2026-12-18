<?php

namespace App\Http\Requests\Node;

use App\Models\Node;
use App\Repositories\Contracts\NodeRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class NodeDeleteRequest extends FormRequest
{
    public function authorize(NodeRepositoryInterface $repository): bool
    {
        $node = $repository->getNodeById($this->route('id'));
        return $this->user()->can('delete', $node);
    }
}
