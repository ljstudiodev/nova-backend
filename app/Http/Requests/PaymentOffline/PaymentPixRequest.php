<?php

namespace App\Http\Requests\PaymentOffline;

use App\Enums\Payment\PaymentMethod;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use App\Policies\CoursePolicy;
use App\Policies\UserPolicy;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use App\Rules\ExistsWithTrashedRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentPixRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id'))],
            'course_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id'))],
            'payment_method' => ['required', Rule::in([PaymentMethod::INSTANT_TRANSFER->value])],
            // vem do preço do curso (merge em prepareForValidation), nunca do client
            'value_paid' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'payment_method' => PaymentMethod::INSTANT_TRANSFER->value,
        ]);

        if (!Auth::user()->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ])){
            $this->merge([
                'user_id' => Auth::id(),
            ]);
        }

        if (is_numeric($this->input('course_id'))){
            $coursePrice = app(CourseRepositoryInterface::class)->getCourseById($this->input('course_id'))->price;
            $this->merge([
                'value_paid' => $coursePrice
            ]);
        }
    }
}
