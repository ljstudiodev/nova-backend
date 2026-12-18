<?php

namespace App\Http\Requests\Training;

use App\Models\Training;
use Illuminate\Foundation\Http\FormRequest;

class TrainingRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', Training::class);
    }
}
