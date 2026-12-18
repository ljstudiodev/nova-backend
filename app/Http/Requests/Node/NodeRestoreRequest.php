<?php

namespace App\Http\Requests\Node;

use App\Repositories\Contracts\NodeRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class NodeRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(NodeRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getNodeByIdWithTrashed($this->route('id')));
    }
}
