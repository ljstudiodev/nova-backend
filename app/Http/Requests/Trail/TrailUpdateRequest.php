<?php

namespace App\Http\Requests\Trail;

use App\Enums\RoleNames;
use App\Rules\UniqueCompositeRule;
use App\Models\Trail;
use App\Repositories\Contracts\TrailRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Policies\CoursePolicy;

class TrailUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(TrailRepositoryInterface $repository): bool
    {
        $trail = $repository->getTrailById($this->route('id'));
        return $this->user()->can('update', $trail);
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
                new UniqueCompositeRule('trails', ['created_by', 'name'], $this->route('id'))
            ],
            'created_by' => [
                'sometimes',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by')),
                new UniqueCompositeRule('trails', ['created_by', 'name'], $this->route('id'))
            ],
            'is_public' => 'sometimes|boolean',
            'completed_at' => 'missing',
            'courses' => 'sometimes|array',
            'courses.*.course_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class)],
            'courses.*.order' => 'required|integer',
        ];
    }

    protected function prepareForValidation()
    {
        if (!Auth::user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])){
            $this->merge([
                'is_public' => false
            ]);
        }
    }
}
