<?php

namespace App\Http\Requests\PaymentCard;

use App\Enums\Payment\PaymentCardBrand;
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

class PaymentCreateAuthorizationRequest extends FormRequest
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
            // rota de cartão: PIX, boleto e free terão as próprias
            'payment_method' => [
                'required',
                Rule::enum(PaymentMethod::class)->only([PaymentMethod::CREDIT, PaymentMethod::DEBIT, PaymentMethod::CREDIT_PRE_AUTHORIZATION])
            ],
            // vem do preço do curso (merge em prepareForValidation), nunca do client
            'value_paid' => ['required', 'integer', 'min:1'],
            'installments' => [
                'required',
                'integer',
                'min:1',
                // débito é sempre à vista
                Rule::when($this->input('payment_method') === PaymentMethod::DEBIT->value, ['max:1']),
            ],
            // 3DS obrigatório: identifica a autenticação feita antes da cobrança
            'md' => ['required', 'string', 'uuid'],
            'card_number' => ['required', 'string', 'digits_between:13,19'],
            'card_expiration_month' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])$/'],
            'card_expiration_year' => ['required', 'string', 'digits:2'],
            'card_cardholder_name' => ['required', 'string', 'max:26'],
            'card_security_code' => ['required', 'string', 'digits_between:3,4'],
            'card_brand' => ['sometimes', 'string', Rule::enum(PaymentCardBrand::class)],
        ];
    }

    protected function prepareForValidation()
    {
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
