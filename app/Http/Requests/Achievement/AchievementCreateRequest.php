<?php

namespace App\Http\Requests\Achievement;

use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Policies\UserPolicy;

class AchievementCreateRequest extends FormRequest
{
    protected function prepareForValidation(){
        $this->merge([
            'created_by' => $this->user()->id
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Achievement::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:achievements,name',
            'created_by' => [
                'required',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by')),
            ],
            'family_key' => 'sometimes|nullable|string',
            'level' => ['required','string', new Enum(AchievementLevels::class)],
            'icon_key' => ['required','string', new Enum(AchievementIcons::class)],
            'background_color' => ['required','string', new enum(AchievementBackgroundColors::class)],
            'is_active' => 'required|boolean',
            'description' => 'sometimes|nullable|string',
        ];
    }
}
