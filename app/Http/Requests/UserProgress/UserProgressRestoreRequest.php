<?php

namespace App\Http\Requests\UserProgress;

use App\Models\UserProgress;
use Illuminate\Foundation\Http\FormRequest;

class UserProgressRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', UserProgress::class);
    }
}
