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

class PaymentInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id'))],
            'course_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class, Course::class, $this->input('course_id'))],
            'payment_method' => ['required', Rule::in([PaymentMethod::BOLETO->value])],
            // vem do preço do curso (merge em prepareForValidation), nunca do client
            'value_paid' => ['required', 'integer', 'min:1'],
            // o cadastro não tem endereço: quando o front enviar, vai para o boleto
            'billing_address' => ['sometimes', 'array'],
            'billing_address.street' => ['sometimes', 'string', 'max:255'],
            'billing_address.number' => ['sometimes', 'string', 'max:20'],
            'billing_address.complement' => ['sometimes', 'nullable', 'string', 'max:255'],
            'billing_address.district' => ['sometimes', 'string', 'max:255'],
            'billing_address.city' => ['sometimes', 'string', 'max:255'],
            'billing_address.state' => ['sometimes', 'string', 'size:2'],
            'billing_address.country' => ['sometimes', 'string', 'size:3'],
            'billing_address.postal_code' => ['sometimes', 'string', 'digits:8'],
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'payment_method' => PaymentMethod::BOLETO->value,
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
