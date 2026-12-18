<?php

namespace App\Http\Requests\AchievementCriteria;

use App\Models\AchievementCriteria;
use Illuminate\Foundation\Http\FormRequest;

class AchievementCriteriaDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', AchievementCriteria::class);
    }
}
