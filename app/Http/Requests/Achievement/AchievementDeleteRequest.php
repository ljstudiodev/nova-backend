<?php

namespace App\Http\Requests\Achievement;

use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;

class AchievementDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', Achievement::class);
    }
}
