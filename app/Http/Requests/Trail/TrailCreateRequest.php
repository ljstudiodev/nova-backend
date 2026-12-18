<?php

namespace App\Http\Requests\Trail;

use App\Enums\RoleNames;
use App\Models\Trail;
use App\Policies\TrailPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Policies\CoursePolicy;

class TrailCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Trail::class);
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
                'required',
                'string',
                Rule::unique('trails')->where(function ($query){
                    return $query->where('created_by', $this->created_by);
                })
            ],
            'is_public' => 'required|boolean',
            'created_by' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('created_by')),
                Rule::unique('trails')->where(function ($query){
                    return $query->where('name', $this->name);
                })
            ],
            'completed_at' => 'prohibited',
            'courses' => 'sometimes|nullable|array',
            'courses.*.course_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class)],
            'courses.*.order' => 'required|integer',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'created_by' => Auth::id(),
        ]);

        if (!Auth::user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])){
            $this->merge([
                'is_public' => false
            ]);
        }
    }
}
