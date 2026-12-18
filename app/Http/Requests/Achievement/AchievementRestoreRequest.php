<?php

namespace App\Http\Requests\Achievement;

use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;

class AchievementRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', Achievement::class);
    }
}
