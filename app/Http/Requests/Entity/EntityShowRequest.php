<?php

namespace App\Http\Requests\Entity;

use App\Models\Entity;
use App\Repositories\Contracts\EntityRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class EntityShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(EntityRepositoryInterface $repository): bool
    {
        $entity = $repository->getEntityById($this->route('id'));
        return $this->user()->can('show', $entity);
    }
}
