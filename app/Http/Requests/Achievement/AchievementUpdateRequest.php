<?php

namespace App\Http\Requests\Achievement;

use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Policies\UserPolicy;

class AchievementUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', Achievement::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                Rule::unique('achievements', 'name')
                    ->ignore($this->route('id')),
            ],
            'created_by' => [
                'sometimes',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by')),
            ],
            'family_key' => 'sometimes|nullable|string',
            'level' => ['sometimes','string', new Enum(AchievementLevels::class)],
            'icon_key' => ['sometimes','string', new Enum(AchievementIcons::class)],
            'background_color' => ['sometimes','string', new Enum(AchievementBackgroundColors::class)],
            'is_active' => 'sometimes|boolean',
            'description' => 'sometimes|nullable|string',
        ];
    }
}
