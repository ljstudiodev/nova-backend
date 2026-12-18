<?php

namespace App\Validators\Achievement;

use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Rules\UserAchievementExistsRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class AchievementValidator
{
    private array $rules;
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
    public function __construct()
    {
        $this->rules[CrudRules::GET->value] = [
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

                    $fail('The :attribute must be a achievement level type or an array of achievement level.');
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

                    $fail('The :attribute must be a icon key type or an array of achievement icon key.');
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

                    $fail('The :attribute must be a achievement background color type or an array of achievement background color.');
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
        $this->rules[CrudRules::CREATE->value] = [
            'name' => 'required|string|unique:achievements,name',
            'created_by' => [
                'required',
                'exists:users,id',
            ],
            'family_key' => 'sometimes|nullable|string',
            'level' => ['required','string', new Enum(AchievementLevels::class)],
            'icon_key' => ['required','string', new Enum(AchievementIcons::class)],
            'background_color' => ['required','string', new Enum(AchievementBackgroundColors::class)],
            'is_active' => 'required|boolean',
            'description' => 'sometimes|nullable|string',
        ];
        $this->rules[CrudRules::UPDATE->value] = [
            'name' => ['sometimes','string'],
            'created_by' => [
                'sometimes',
                'exists:users,id',
            ],
            'family_key' => 'sometimes|nullable|string',
            'level' => ['sometimes','string', new Enum(AchievementLevels::class)],
            'icon_key' => ['sometimes','string', new Enum(AchievementIcons::class)],
            'background_color' => ['sometimes','string', new Enum(AchievementBackgroundColors::class)],
            'is_active' => 'sometimes|boolean',
            'description' => 'sometimes|nullable|string',
        ];
        $this->rules[CustomRules::UPDATE_SEEN_AT->value] = [
            'user_id' => [
                'required',
                'exists:users,id',
            ],
            'seen_at' => 'required|date',
        ];
    }

    public function validate(CrudRules|CustomRules $method, ?AchievementServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE){
            $rules[$method->value]['name'][] = Rule::unique('achievements', 'name')->ignore($id);
        }

        if($method === CustomRules::UPDATE_SEEN_AT){
            $rules[$method->value]['user_id'][] = new UserAchievementExistsRule($id);
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
