<?php

namespace App\Http\Requests\AchievementCriteria;

use App\Models\AchievementCriteria;
use Illuminate\Foundation\Http\FormRequest;

class AchievementCriteriaRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', AchievementCriteria::class);
    }
}
