<?php

namespace App\Http\Requests\Trail;

use App\Repositories\Contracts\TrailRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class TrailRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(TrailRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getTrailByIdWithTrashed($this->route('id')));
    }
}
