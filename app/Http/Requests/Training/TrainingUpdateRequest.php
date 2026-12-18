<?php

namespace App\Http\Requests\Training;

use App\Enums\TrainingTypes;
use App\Models\Training;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Entity;
use App\Policies\EntityPolicy;

class TrainingUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', Training::class);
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
                Rule::unique('trainings', 'name')
                    ->ignore($this->route('id')),
            ],
            'entity_id' => ['sometimes', 'integer', ExistsWithTrashedRule::make($this->user(), 'entities', 'id', EntityPolicy::class, Entity::class, $this->input('entity_id'))],
            'training_type' => ['sometimes', new Enum(TrainingTypes::class)],
            'logo' => 'sometimes|string',
            'icon' => 'sometimes|string',
        ];
    }
}
