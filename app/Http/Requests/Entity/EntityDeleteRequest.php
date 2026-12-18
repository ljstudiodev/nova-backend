<?php

namespace App\Http\Requests\Entity;

use App\Models\Entity;
use Illuminate\Foundation\Http\FormRequest;

class EntityDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', Entity::class);
    }
}
