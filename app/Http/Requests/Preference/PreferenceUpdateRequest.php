<?php

namespace App\Http\Requests\Preference;

use App\Enums\TrainingTypes;
use App\Rules\UniqueCompositeRule;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Entity;
use App\Policies\UserPolicy;
use App\Policies\EntityPolicy;

class PreferenceUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(PreferenceRepositoryInterface $repository): bool
    {
        $preference = $repository->getPreferenceById($this->route('id'));
        return $this->user()->can('update', $preference);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'sometimes',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
            ],
            'entity_id' => [
                'sometimes',
                'nullable',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'entities', 'id', EntityPolicy::class, Entity::class, $this->input('entity_id')),
                new UniqueCompositeRule('preferences', ['user_id', 'entity_id'], $this->route('id'))
            ],
            'training_type' => [
                'sometimes',
                'nullable',
                new Enum(TrainingTypes::class),
                new UniqueCompositeRule('preferences', ['user_id', 'training_type'], $this->route('id'))
            ],
            'extras' => 'sometimes|nullable|string'
        ];
    }
}
