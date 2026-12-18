<?php

namespace App\Http\Requests\Preference;

use App\Enums\RoleNames;
use App\Enums\TrainingTypes;
use App\Models\Preference;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Entity;
use App\Policies\UserPolicy;
use App\Policies\EntityPolicy;

class PreferenceCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Preference::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
            ],
            'entity_id' => [
                'sometimes',
                'nullable',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'entities', 'id', EntityPolicy::class, Entity::class, $this->input('entity_id')),
                Rule::unique('preferences')
                    ->where(fn ($query) =>
                        $query->where('user_id', $this->user_id)
                    ),
            ],
            'training_type' => [
                'sometimes',
                'nullable',
                new Enum(TrainingTypes::class),
                Rule::unique('preferences')
                    ->where(fn ($query) =>
                        $query->where('user_id', $this->user_id)
                    ),
            ],
            'extra' => 'sometimes|nullable|string'
        ];
    }

    protected function prepareForValidation(): void
    {
        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ])){
            $this->merge([
                'user_id' => Auth::id(),
            ]);
        }
    }

}
