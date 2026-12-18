<?php

namespace App\Http\Requests\UserWishList;

use App\Enums\RoleNames;
use App\Models\UserWishList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Models\Course;
use App\Policies\UserPolicy;
use App\Policies\CoursePolicy;

class UserWishListCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', UserWishList::class);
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
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id')),
                Rule::unique('user_wish_lists')->where(function ($query){
                    return $query->where('course_id', $this->course_id);
                })
            ],
            'course_id' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id')),
                Rule::unique('user_wish_lists')->where(function ($query){
                    return $query->where('user_id', $this->user_id);
                })
            ]
        ];
    }

    protected function prepareForValidation(){
        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ])){
            $this->merge([
                'user_id' => Auth::id()
            ]);
        }
    }
}
