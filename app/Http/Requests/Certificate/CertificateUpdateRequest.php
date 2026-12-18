<?php

namespace App\Http\Requests\Certificate;

use App\Enums\RoleNames;
use App\Repositories\Contracts\CertificateRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class CertificateUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CertificateRepositoryInterface $repository): bool
    {
        return $this->user()->can('update', $repository->getCertificateById($this->route('id')));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => 'missing',
            'course_id' => 'missing',
            'due_date' => 'sometimes|nullable|date',
            'supervisor_id' => [
                'sometimes',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('supervisor_id'))
            ],
            'certificate_hash' => 'missing',
            'is_active' => 'missing'
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->user()->hasAnyRole([
            RoleNames::TRAINER->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
        ])){
            $this->merge([
                'supervisor_id' => $this->user()->id,
            ]);
        }
    }

}
