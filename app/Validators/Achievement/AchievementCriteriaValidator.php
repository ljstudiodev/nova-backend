<?php

namespace App\Validators\Achievement;

use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Enums\AchievementMetrics;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\AchievementCriteria;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class AchievementCriteriaValidator
{
    private array $rules;
    private const ORDER_COLUMNS = [
        'id',
        'achievement_id',
        'metric',
        'course_id',
        'trail_id',
        'training_id',
        'exam_id',
        'target_value',
        'created_at',
        'updated_at',
    ];

    private const DUPLICATE_MESSAGE = 'This achievement already has a criterion with this metric and target value '
        .'(it may be a deleted one, which can be restored). For another item, use another achievement.';

    public function __construct()
    {
        $this->rules[CrudRules::GET->value] = [
            'achievement_id' => [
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
            'metric' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => AchievementMetrics::tryFrom($v) instanceof AchievementMetrics)
                    ){
                        return;
                    }

                    if (!is_array($value) && AchievementMetrics::tryFrom($value) instanceof AchievementMetrics) {
                        return;
                    }

                    $fail('The :attribute must be a achievement metric type or an array of achievement metric.');
                }
            ],
            'course_id' => [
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
            'trail_id' => [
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
            'training_id' => [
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
            'exam_id' => [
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
            'target_value' => 'prohibited',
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
            'achievement_id' => [
                'required',
                'integer',
                'exists:achievements,id',
            ],
            'metric' => ['required','string', new Enum(AchievementMetrics::class)],
            'course_id' => ['sometimes', 'nullable', 'exists:courses,id'],
            'trail_id' => ['sometimes', 'nullable', 'exists:trails,id'],
            'training_id' => ['sometimes', 'nullable', 'exists:trainings,id'],
            'exam_id' => ['sometimes', 'nullable', 'exists:exams,id'],
            'target_value' => ['integer', 'required']
        ];
        $this->rules[CrudRules::UPDATE->value] = [
            'achievement_id' => ['sometimes', 'exists:achievements,id',],
            'metric' => ['sometimes','string', new Enum(AchievementMetrics::class)],
            'course_id' => ['sometimes', 'nullable', 'exists:courses,id',],
            'trail_id' => ['sometimes', 'nullable', 'exists:trails,id',],
            'training_id' => ['sometimes', 'nullable', 'exists:trainings,id',],
            'exam_id' => ['sometimes', 'nullable', 'exists:exams,id'],
            'target_value' => ['sometimes','integer']
        ];
        $this->rules[CustomRules::ADD_USER_ACHIEVEMENTS->value] = [
            'user_id' => 'required|exists:users,id',
            'metric' => ['required', new Enum(AchievementMetrics::class)],
        ];
    }

    public function validate(
        CrudRules|CustomRules $method,
        AchievementCriteriaServiceDTO|UserAchievementServiceDTO|null $dto,
        ?int $id = null,
        ?AchievementCriteria $criteria = null
    ){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::CREATE || $method == CrudRules::UPDATE){

            $achievementId = $dto?->achievement_id ?? $criteria?->achievement_id;
            $metric        = $dto?->metric ?? $criteria?->metric;
            $targetValue   = $dto?->target_value ?? $criteria?->target_value;

            // Colunas nullable: "enviado como null" precisa limpar o valor salvo (trocar de alvo),
            // por isso o fallback para o registro so vale quando o campo NAO veio na request.
            $courseId   = $dto?->has('course_id') ? $dto->course_id : $criteria?->course_id;
            $trailId    = $dto?->has('trail_id') ? $dto->trail_id : $criteria?->trail_id;
            $trainingId = $dto?->has('training_id') ? $dto->training_id : $criteria?->training_id;
            $examId     = $dto?->has('exam_id') ? $dto->exam_id : $criteria?->exam_id;

            $rules[$method->value]['achievement_id'][] = Rule::unique('achievement_criteria', 'achievement_id')
                ->where(fn ($query) => $query
                    ->where('target_value', $targetValue)
                    ->where('metric', $metric)
                )
                ->when($method == CrudRules::UPDATE, function ($subQuery) use ($id){
                    $subQuery->ignore($id);
                });
            $rules[$method->value]['metric'][] = Rule::unique('achievement_criteria', 'metric')
                ->where(fn ($query) => $query
                    ->where('achievement_id', $achievementId)
                    ->where('target_value', $targetValue)
                )
                ->when($method == CrudRules::UPDATE, function ($subQuery) use ($id){
                    $subQuery->ignore($id);
                });
            $rules[$method->value]['target_value'][] = Rule::unique('achievement_criteria', 'target_value')
                ->where(fn ($query) => $query
                    ->where('achievement_id', $achievementId)
                    ->where('metric', $metric)
                )
                ->when($method == CrudRules::UPDATE, function ($subQuery) use ($id){
                    $subQuery->ignore($id);
                });

            $rules[$method->value]['course_id'][] = Rule::prohibitedIf(
                fn () => filled($trailId) || filled($trainingId) || filled($examId)
            );
            $rules[$method->value]['trail_id'][] = Rule::prohibitedIf(
                fn () => filled($courseId) || filled($trainingId) || filled($examId)
            );
            $rules[$method->value]['training_id'][] = Rule::prohibitedIf(
                fn () => filled($courseId) || filled($trailId) || filled($examId)
            );
            $rules[$method->value]['exam_id'][] = Rule::prohibitedIf(
                fn () => filled($courseId) || filled($trailId) || filled($trainingId)
            );
        }

        $validator = Validator::make($data, $rules[$method->value], [
            'achievement_id.unique' => self::DUPLICATE_MESSAGE,
            'metric.unique' => self::DUPLICATE_MESSAGE,
            'target_value.unique' => self::DUPLICATE_MESSAGE,
        ]);

        if ($method == CrudRules::CREATE || $method == CrudRules::UPDATE) {
            // Roda sobre o estado final (request + registro): um update parcial tambem
            // precisa resultar em um criterio coerente.
            $items = array_filter([
                'course_id' => $courseId,
                'trail_id' => $trailId,
                'training_id' => $trainingId,
                'exam_id' => $examId,
            ], fn ($value) => filled($value));

            $validator->after(fn ($validator) => $this->validateItemCriterion($validator, $items, $metric, $targetValue));
        }

        $validator->validate();
    }

    /**
     * Criterio por item: a metrica precisa ser a do item e a meta e sempre 1.
     * Mais de um item ja e barrado pelas regras prohibitedIf.
     */
    private function validateItemCriterion(
        \Illuminate\Validation\Validator $validator,
        array $items,
        AchievementMetrics|string|null $metric,
        ?int $targetValue
    ): void {
        if (count($items) !== 1) {
            return;
        }

        $column = array_key_first($items);
        $metric = is_string($metric) ? AchievementMetrics::tryFrom($metric) : $metric;

        if ($metric !== null && $metric->itemColumn() !== $column) {
            $allowed = collect(AchievementMetrics::cases())
                ->first(fn (AchievementMetrics $case) => $case->itemColumn() === $column);

            $validator->errors()->add($column, "The {$column} can only be used with the {$allowed->value} metric.");
        }

        if ($targetValue !== null && $targetValue !== 1) {
            $validator->errors()->add('target_value', 'A criterion for a specific item must have a target_value of 1.');
        }
    }
}
