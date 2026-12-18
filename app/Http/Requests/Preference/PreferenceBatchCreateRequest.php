<?php

namespace App\Http\Requests\Preference;

use App\Enums\TrainingTypes;
use App\Models\Preference;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Policies\EntityPolicy;

class PreferenceBatchCreateRequest extends FormRequest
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
            'training_types' => [
                'required_without:entity_ids',
                'nullable',
                'array',
            ],
            'training_types.*' => [
                new Enum(TrainingTypes::class),
            ],
            'entity_ids' => [
                'required_without:training_types',
                'nullable',
                'array',
            ],
            'entity_ids.*' => [
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'entities', 'id', EntityPolicy::class),
            ],
        ];
    }
}
