<?php

namespace App\Http\Requests\Achievement;

use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use App\Enums\OrderDirection;
use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class AchievementListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'name',
        'family_key',
        'level',
        'icon_key',
        'background_color',
        'is_active',
        'created_at',
        'updated_at',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Achievement::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|nullable|string',
            'created_by' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'family_key' => 'sometimes|nullable|string',
            'level' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => AchievementLevels::tryFrom($v) instanceof AchievementLevels)
                    ){
                        return;
                    }

                    if (!is_array($value) && AchievementLevels::tryFrom($value) instanceof AchievementLevels) {
                        return;
                    }

                    $fail('The :attribute must be a training type or an array of achievement level.');
                }
            ],
            'icon_key' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => AchievementIcons::tryFrom($v) instanceof AchievementIcons)
                    ){
                        return;
                    }

                    if (!is_array($value) && AchievementIcons::tryFrom($value) instanceof AchievementIcons) {
                        return;
                    }

                    $fail('The :attribute must be a training type or an array of achievement icon key.');
                }
            ],
            'background_color' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => AchievementBackgroundColors::tryFrom($v) instanceof AchievementBackgroundColors)
                    ){
                        return;
                    }

                    if (!is_array($value) && AchievementBackgroundColors::tryFrom($value) instanceof AchievementBackgroundColors) {
                        return;
                    }

                    $fail('The :attribute must be a training type or an array of achievement background color.');
                }
            ],
            'is_active' => 'sometimes|nullable|boolean',
            'description' => 'sometimes|nullable|string',
            'perPage' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if ($value === 'all') {
                        return;
                    }

                    if (filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value > 0) {
                        return;
                    }

                    $fail('The :attribute must be a positive integer or "all".');
                },
            ],
            'created_at' => 'sometimes|nullable|array|min:2|max:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array|min:2|max:2',
            'updated_at.*' => 'date',
            'orderColumn' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(self::ORDER_COLUMNS)
            ],
            'orderDirection' => [
                'sometimes',
                'nullable',
                new Enum(OrderDirection::class)
            ],
        ];
    }
}
