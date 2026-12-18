<?php

namespace App\Http\Requests\Entity;

use App\Models\Entity;
use Illuminate\Foundation\Http\FormRequest;

class EntityRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', Entity::class);
    }
}
