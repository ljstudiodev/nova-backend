<?php

namespace App\Http\Requests\AchievementCriteria;

use App\Models\AchievementCriteria;
use Illuminate\Foundation\Http\FormRequest;

class AchievementCriteriaShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('show', AchievementCriteria::class);
    }
}
